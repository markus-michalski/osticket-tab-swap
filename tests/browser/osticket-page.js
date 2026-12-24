/**
 * Builds a page that behaves like the ticket view of osTicket 1.18.5.
 *
 * Markup and handlers are shortened and modified excerpts from osTicket 1.18.5,
 * Copyright (c) osTicket.com, released under the GNU General Public License v2
 * (https://github.com/osTicket/osTicket), in the load order of the original:
 * jQuery in the head, the plugin script before the tabs, scp.js in the footer.
 */
const fs = require('fs');
const path = require('path');

const root = path.join(__dirname, '..', '..');
const jquery = fs.readFileSync(require.resolve('jquery/dist/jquery.min.js'), 'utf8');

/** The script as the plugin prints it, taken from the nowdoc in the plugin class. */
function pluginScript() {
    const php = fs.readFileSync(path.join(root, 'class.TabSwapPlugin.php'), 'utf8');
    const match = php.match(/<<<'JS'\n([\s\S]*?)\nJS;/);
    if (!match) throw new Error('Inline script not found in class.TabSwapPlugin.php');
    return match[1];
}

// include/staff/ticket-view.inc.php and templates/thread-entries.tmpl.php
// blockReply: osTicket shows neither tab nor form. plugin: how often the script is printed,
// once per plugin instance.
function ticketView({ plugin = 1, canReply = true, blockReply = false } = {}) {
    canReply = canReply && !blockReply;
    return `
${`<script data-plugin="tab-swap">${pluginScript()}</script>`.repeat(plugin)}
${canReply ? '<a href="#post-reply" class="post-response">Reply button</a>' : ''}
<a href="#post-note" id="post-note" class="post-response">Note button</a>
<ul class="tabs" id="ticket_tabs">
    <li class="active"><a id="ticket-thread-tab" href="#ticket_thread">Ticket Thread</a></li>
    <li><a id="ticket-tasks-tab" href="#tasks">Tasks</a></li>
</ul>
<div id="ticket_tabs_container">
    <div id="ticket_thread" class="tab_content">
        <div id="ticketThread">Thread</div>
        <script>
        $(function() {
            if ($.thread) $.thread.onLoad('ticketThread');
        });
        </script>
        <div class="actions" id="response_options">
            <ul class="tabs" id="response-tabs">
                ${canReply ? '<li class="active "><a href="#reply" id="post-reply-tab">Post Reply</a></li>' : ''}
                ${blockReply ? '' : '<li><a href="#note" id="post-note-tab">Post Internal Note</a></li>'}
            </ul>
            ${canReply ? '<form id="reply" class="tab_content"><textarea name="response"></textarea></form>' : ''}
            ${blockReply ? '' : '<form id="note" class="hidden tab_content"><textarea name="note"></textarea></form>'}
        </div>
    </div>
    <div id="tasks" class="tab_content" style="display:none">Task list</div>
</div>
<script>
$(function() {
    $('a.post-response').click(function (e) {
        var $r = $('ul.tabs > li > a'+$(this).attr('href')+'-tab');
        if ($r.length) {
            var $t = $('ul#ticket_tabs > li > a#ticket-thread-tab');
            if ($t.length && !$t.hasClass('active'))
                $t.trigger('click');
            if (!$r.hasClass('active'))
                $r.trigger('click');
        }
        return false;
    });
});
</script>`;
}

// scp/js/thread.js, only loaded by tickets.php and tasks.php
const threadJs = `
$.thread = {
    onLoad: function(container) {
        var $container = $('#'+container);
        if (!document.location.hash)
            $('.actions .tabs li:visible:first:not(.active) a', $container.parent()).trigger('click');
    }
};`;

// scp/js/scp.js
const scpJs = `
var scp_prep = function() {
    if (window.location.hash) {
        $('ul.tabs li a[href="' + window.location.hash + '"]').trigger('click');
    }
};
$(document).ready(scp_prep);
$(document).on('pjax:end', scp_prep);

$(document).on('click.tab', 'ul.tabs > li > a', function(e) {
    e.preventDefault();
    var $this = $(this),
        $ul = $(this).closest('ul'),
        $container = $('#'+$ul.attr('id')+'_container');
    if (!$container.length)
        $container = $ul.parent();

    var $tab = $($this.attr('href'), $container);
    $tab.addClass('tab_content');
    if ($(this).closest('.tab_content, .dialog').length == 0)
        $.changeHash($(this).attr('href'), true);

    if ($tab.length) {
        $ul.children('li.active').removeClass('active');
        $(this).closest('li').addClass('active');
        $container.children('.tab_content').hide();
        $tab.fadeIn('fast').show();
        return false;
    }
});
$.changeHash = function(hash) {
    document.location.hash = hash.replace(/^#/, '');
};`;

function page(content, { thread = true } = {}) {
    return `<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>.hidden { display: none; }</style>
    <script>${jquery}</script>
    ${thread ? `<script>${threadJs}</script>` : ''}
</head>
<body>
<div id="pjax-container">${content}</div>
<script>${scpJs}</script>
</body>
</html>`;
}

module.exports = { page, pluginScript, ticketView };
