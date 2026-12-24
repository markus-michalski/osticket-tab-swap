<?php

// Only include osTicket classes if they exist (not in test environment)
if (defined('INCLUDE_DIR') && file_exists(INCLUDE_DIR . 'class.plugin.php')) {
    require_once INCLUDE_DIR . 'class.plugin.php';
}

if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

/**
 * Tab Swap Plugin for osTicket 1.18.x
 *
 * Swaps the order of Reply and Internal Note tabs in ticket view,
 * making Internal Note the default active tab.
 *
 * Key Design Decisions:
 * - Uses inline JavaScript instead of external file (no .htaccess modification needed)
 * - Follows osTicket signal pattern for event handling
 * - Allows only one plugin instance
 */
class TabSwapPlugin extends Plugin {

    /** @var string Configuration class name */
    var $config_class = 'TabSwapConfig';

    /**
     * Only one instance makes sense, a second one would output the script twice
     *
     * osTicket then offers no button for another instance.
     *
     * @return bool Always false
     */
    function isMultiInstance() {
        return false;
    }

    /**
     * Refuse a second instance
     *
     * osTicket only hides the button and still accepts the request.
     *
     * @param array $vars   Instance settings
     * @param array $errors Receives the error messages
     * @return PluginInstance|bool New instance or false on failure
     */
    function addInstance($vars, &$errors) {
        if (!$this->canAddInstance()) {
            $errors['err'] = __('This plugin supports only one instance.');
            return false;
        }

        return parent::addInstance($vars, $errors);
    }

    /**
     * Bootstrap plugin - called when osTicket initializes
     *
     * Registers signal handlers if plugin is enabled.
     */
    function bootstrap(): void {
        if ($this->getConfig()->get('enabled')) {
            Signal::connect('object.view', array($this, 'onObjectView'));
        }
    }

    /**
     * Called when plugin is enabled in admin panel
     *
     * Creates the only instance automatically.
     *
     * @return bool|array True on success, array of errors on failure
     */
    function enable() {
        $errors = array();

        // Create the only instance automatically (osTicket Best Practice)
        if ($this->getNumInstances() === 0) {
            $vars = array(
                'name' => $this->getName(),
                'isactive' => 1,
                'notes' => 'Auto-created singleton instance',
                // osTicket does not apply the default from getOptions() here
                'enabled' => 1
            );

            // osTicket returns the instance even when it could not save the settings. The
            // instance is then switched off, and the reason can be missing.
            $instance = $this->addInstance($vars, $errors);
            if (!$instance || !$instance->isEnabled()) {
                if (!$errors) {
                    $errors['err'] = __('Unable to save the plugin settings.');
                }
                // Log failure in debug mode only (avoid information disclosure)
                if (defined('DEBUG') && DEBUG && function_exists('error_log')) {
                    error_log('Tab Swap Plugin: Failed to set up the instance');
                    // Note: $errors not logged - may contain sensitive data
                }
                return $errors;
            }
        }

        return true;
    }

    /**
     * Called when plugin is disabled in admin panel
     *
     * @return bool Always true
     */
    function disable(): bool {
        return true;
    }

    /**
     * Signal handler for object.view
     *
     * Injects tab swap JavaScript when an agent views a Ticket.
     * Guards against non-Ticket objects and the client portal.
     *
     * @param object $object The object being viewed (Ticket, Task, etc.)
     */
    function onObjectView($object): void {
        // osTicket sends this signal in the client portal too. The constant is defined
        // after bootstrap(), so it can only be checked here.
        if (!defined('OSTSCPINC')) {
            return;
        }

        if (!($object instanceof Ticket)) {
            return;
        }

        $this->injectScript();
    }

    /**
     * Inject inline JavaScript to perform tab swap
     *
     * Uses inline script instead of external file to avoid .htaccess modifications.
     */
    function injectScript(): void {
        $script = $this->getInlineScript();

        // CSP Nonce support (future-proof for stricter osTicket CSP policies)
        $nonce = defined('CSP_NONCE')
            ? sprintf(' nonce="%s"', htmlspecialchars(CSP_NONCE, ENT_QUOTES, 'UTF-8'))
            : '';

        echo sprintf(
            '<script data-plugin="tab-swap"%s>%s</script>',
            $nonce,
            $script
        );
    }

    /**
     * Get inline JavaScript for tab swapping
     *
     * Self-contained script that:
     * - Runs once per ticket view, osTicket prints it again with every PJAX view
     * - Leaves no observer or event listener behind
     * - Guards against missing elements
     * - Leaves the active tab and the visible form to osTicket's own tab handler
     *
     * @return string JavaScript code
     */
    protected function getInlineScript(): string {
        return <<<'JS'
(function(){
    "use strict";

    // Guard: osTicket's tab handler needs jQuery, never swap without it
    if (typeof jQuery === 'undefined') return;

    function swapTabs() {
        var replyTab = document.getElementById('post-reply-tab');
        var noteTab = document.getElementById('post-note-tab');
        var replyForm = document.getElementById('reply');
        var noteForm = document.getElementById('note');

        // Guard: Required elements must exist (without reply permission they do not)
        if (!replyTab || !noteTab || !replyForm || !noteForm) return;

        // Guard: Tabs must be visible
        if (replyTab.offsetParent === null || noteTab.offsetParent === null) return;

        // Already swapped: leave the tab the agent has chosen alone
        var replyLi = replyTab.parentNode;
        var noteLi = noteTab.parentNode;
        if (noteLi.compareDocumentPosition(replyLi) & Node.DOCUMENT_POSITION_FOLLOWING) return;

        replyLi.parentNode.insertBefore(noteLi, replyLi);

        // Open the note through osTicket's own tab handler, which keeps tab and form
        // in step. It is bound in the page footer, so wait until the page is ready.
        // osTicket opens #reply and #note itself. A second click on an open tab would
        // queue another fade-in that shows the form again after a quick switch.
        jQuery(function() {
            if (/^#(reply|note)$/.test(window.location.hash)) return;
            if (jQuery(noteLi).hasClass('active')) return;
            jQuery(noteTab).trigger('click');
        });
    }

    // PJAX inserts the ticket view before it runs this script. Swap at once, because
    // osTicket may hide the tabs right afterwards (#tasks). On a full page load the
    // tabs follow after this script.
    if (document.getElementById('post-note-tab')) {
        swapTabs();
    } else {
        jQuery(swapTabs);
    }
})();
JS;
    }
}
