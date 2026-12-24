const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
    testDir: 'tests/browser',
    fullyParallel: true,
    forbidOnly: !!process.env.CI,
    use: { browserName: 'chromium' }
});
