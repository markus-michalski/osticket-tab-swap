const { test, expect } = require('@playwright/test');
const { page: osticketPage, pluginScript, ticketView } = require('./osticket-page');

const TICKET_URL = 'http://osticket.test/scp/tickets.php?id=1';

async function open(page, { hash = '', html = osticketPage(ticketView()) } = {}) {
    await page.route('http://osticket.test/**', route =>
        route.fulfill({ contentType: 'text/html', body: html }));
    await page.goto(TICKET_URL + hash);
}

/** Like jquery.pjax.js: change the URL, insert the content, then send pjax:end. */
async function pjaxLoad(page, content, hash = '') {
    await page.evaluate(({ url, content }) => {
        history.pushState(null, '', url);
        jQuery('#pjax-container').html(content);
        jQuery(document).trigger('pjax:end');
    }, { url: TICKET_URL + hash, content });
}

/** Let all pending jQuery ready callbacks run. */
async function settle(page) {
    await page.evaluate(() => new Promise(resolve => jQuery(() => setTimeout(resolve, 50))));
}

/** The highlighted tab and the visible form have to match. */
async function expectOpen(page, name) {
    await settle(page);
    const other = name === 'note' ? 'reply' : 'note';
    await expect(page.locator('#response-tabs > li.active > a')).toHaveAttribute('href', '#' + name);
    await expect(page.locator('#' + name)).toBeVisible();
    await expect(page.locator('#' + other)).toBeHidden();
    // osTicket keeps the state on the <li> and never cleans up the <a>
    await expect(page.locator('#response-tabs > li > a.active')).toHaveCount(0);
}

async function expectNoteFirst(page) {
    await expect(page.locator('#response-tabs > li > a')).toHaveText(['Post Internal Note', 'Post Reply']);
}

test('the page without the plugin opens the reply form', async ({ page }) => {
    await open(page, { html: osticketPage(ticketView({ plugin: false })) });
    await expectOpen(page, 'reply');
});

for (const hash of ['', '#note', '#ticket_thread', '#entry-12']) {
    test(`note comes first and is open with hash "${hash}"`, async ({ page }) => {
        await open(page, { hash });
        await expectNoteFirst(page);
        await expectOpen(page, 'note');
        expect(new URL(page.url()).hash).toBe(hash);
    });
}

for (const hash of ['', '#note', '#ticket_thread']) {
    test(`a switch right after loading with hash "${hash}" is final`, async ({ page }) => {
        await open(page, { hash });
        await settle(page);
        await page.evaluate(() => jQuery('a[href="#post-reply"]').trigger('click'));
        // Longer than two fade-ins of osTicket (200 ms each)
        await page.waitForTimeout(600);
        await expectOpen(page, 'reply');
    });
}

test('hash #reply opens the reply form', async ({ page }) => {
    await open(page, { hash: '#reply' });
    await expectNoteFirst(page);
    await expectOpen(page, 'reply');
});

test('hash #tasks keeps the task list open', async ({ page }) => {
    await open(page, { hash: '#tasks' });
    await settle(page);
    await expect(page.locator('#tasks')).toBeVisible();
    await expect(page.locator('#ticket_thread')).toBeHidden();

    await page.click('#ticket-thread-tab');
    await expectOpen(page, 'note');
});

test('the buttons at the top always open the matching form', async ({ page }) => {
    await open(page);
    await settle(page);

    await page.click('a[href="#post-reply"]');
    await expectOpen(page, 'reply');
    await page.click('#post-note');
    await expectOpen(page, 'note');
    await page.click('a[href="#post-reply"]');
    await expectOpen(page, 'reply');
});

test('tabs and buttons can be mixed', async ({ page }) => {
    await open(page);
    await settle(page);

    await page.click('#post-reply-tab');
    await expectOpen(page, 'reply');
    await page.click('#post-note');
    await expectOpen(page, 'note');
    await page.click('a[href="#post-reply"]');
    await expectOpen(page, 'reply');
    await page.click('#post-note-tab');
    await expectOpen(page, 'note');
});

test('tab and form match after the reply button and a reload', async ({ page }) => {
    await open(page);
    await settle(page);
    await page.click('a[href="#post-reply"]');
    await expectOpen(page, 'reply');
    expect(page.url()).toContain('#ticket_thread');

    await page.reload();
    await expectOpen(page, 'note');
});

/** Count observers that are still active and listeners on document. */
async function trackLeaks(page) {
    await page.addInitScript(() => {
        window.activeObservers = new Set();
        const { observe, disconnect } = MutationObserver.prototype;
        MutationObserver.prototype.observe = function (...args) {
            window.activeObservers.add(this);
            return observe.apply(this, args);
        };
        MutationObserver.prototype.disconnect = function () {
            window.activeObservers.delete(this);
            return disconnect.apply(this);
        };

        window.nativeListeners = 0;
        const { addEventListener } = document;
        document.addEventListener = function (...args) {
            window.nativeListeners++;
            return addEventListener.apply(this, args);
        };
    });
}

function countLeaks(page) {
    return page.evaluate(() => ({
        observers: window.activeObservers.size,
        native: window.nativeListeners,
        jquery: Object.values(jQuery._data(document, 'events')).reduce((sum, list) => sum + list.length, 0),
    }));
}

for (const canReply of [true, false]) {
    test(`views ${canReply ? 'with' : 'without'} reply permission leave nothing behind`, async ({ page }) => {
        await trackLeaks(page);
        await open(page, { html: osticketPage('<p>Dashboard</p>') });
        await settle(page);
        const before = await countLeaks(page);
        for (let i = 0; i < 3; i++) {
            await pjaxLoad(page, ticketView({ canReply }));
            await settle(page);
        }
        expect(await countLeaks(page)).toEqual(before);
    });

    test(`a full load ${canReply ? 'with' : 'without'} reply permission leaves nothing behind`, async ({ page }) => {
        await trackLeaks(page);
        await open(page, { html: osticketPage(ticketView({ plugin: false, canReply })) });
        await settle(page);
        const before = await countLeaks(page);
        await page.unroute('http://osticket.test/**');
        await open(page, { html: osticketPage(ticketView({ canReply })) });
        await page.reload();
        await settle(page);
        expect(await countLeaks(page)).toEqual(before);
    });
}

test.describe('PJAX navigation', () => {
    for (const thread of [true, false]) {
        test(`opens the note form, thread.js ${thread ? 'loaded' : 'missing'}`, async ({ page }) => {
            await open(page, { html: osticketPage('<p>Dashboard</p>', { thread }) });
            await pjaxLoad(page, ticketView());
            await expectNoteFirst(page);
            await expectOpen(page, 'note');

            await page.click('a[href="#post-reply"]');
            await expectOpen(page, 'reply');
            await page.click('#post-note');
            await expectOpen(page, 'note');
        });
    }

    test('swaps the tabs when #tasks hides the thread', async ({ page }) => {
        await open(page, { html: osticketPage('<p>Dashboard</p>') });
        await pjaxLoad(page, ticketView(), '#tasks');
        await expectNoteFirst(page);
        await expect(page.locator('#tasks')).toBeVisible();

        await page.click('#ticket-thread-tab');
        await expectOpen(page, 'note');
    });

    test('respects #reply', async ({ page }) => {
        await open(page, { html: osticketPage('<p>Dashboard</p>') });
        await pjaxLoad(page, ticketView(), '#reply');
        await expectNoteFirst(page);
        await expectOpen(page, 'reply');
    });

    test('keeps the open reply form when the browser goes back to the ticket', async ({ page }) => {
        await open(page, { hash: '#ticket_thread' });
        await settle(page);
        await page.click('a[href="#post-reply"]');
        await expectOpen(page, 'reply');

        // PJAX restores the content as it was left and runs its inline scripts again
        const cached = await page.evaluate(() => document.getElementById('pjax-container').innerHTML);
        await pjaxLoad(page, '<p>Dashboard</p>');
        await pjaxLoad(page, cached, '#ticket_thread');

        await expectNoteFirst(page);
        await expectOpen(page, 'reply');
    });

    test('works after a ticket without reply permission', async ({ page }) => {
        await open(page, { html: osticketPage(ticketView({ canReply: false })) });
        await settle(page);
        await pjaxLoad(page, ticketView());
        await expectNoteFirst(page);
        await expectOpen(page, 'note');
    });
});

test('running the script again does not close an open reply form', async ({ page }) => {
    await open(page);
    await settle(page);
    await page.click('#post-reply-tab');

    await page.addScriptTag({ content: pluginScript() });
    await expectNoteFirst(page);
    await expectOpen(page, 'reply');
});

test('the tabs stay unchanged without jQuery', async ({ page }) => {
    await open(page, { html: `<body>${ticketView()}</body>` });
    await expect(page.locator('#response-tabs > li > a')).toHaveText(['Post Reply', 'Post Internal Note']);
    await expect(page.locator('#response-tabs > li.active > a')).toHaveAttribute('href', '#reply');
});

test('a ticket without reply permission stays unchanged', async ({ page }) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error));
    await open(page, { html: osticketPage(ticketView({ canReply: false })) });
    await settle(page);
    await expect(page.locator('#response-tabs > li > a')).toHaveText(['Post Internal Note']);
    await expect(page.locator('#note')).toBeVisible();
    expect(errors).toEqual([]);
});
