<?php
/**
 * Demo Environment Helpers
 * ------------------------
 * When APP_ENV=demo the application runs as a safe, read-mostly sandbox for
 * external reviewers:
 *   - outbound email is suppressed (logged only, never delivered)
 *   - platform / school settings cannot be changed
 *   - destructive account and school operations are refused
 *   - a visible DEMO banner is rendered on every internal page
 *
 * Demo mode never weakens authentication or tenant isolation; it only adds
 * restrictions on top of the normal RBAC rules.
 */

if (!function_exists('isDemoEnvironment')) {
    function isDemoEnvironment(): bool
    {
        return defined('APP_ENV') && APP_ENV === 'demo';
    }
}

if (!function_exists('demoBannerHtml')) {
    function demoBannerHtml(): string
    {
        if (!isDemoEnvironment()) {
            return '';
        }
        return '<div class="demo-environment-banner" role="status" style="background:#b45309;color:#fff;padding:.5rem 1rem;font-weight:600;font-size:.85rem;text-align:center;">'
            . '<i class="fas fa-flask me-2"></i>DEMO ENVIRONMENT — this data is synthetic. Emails are not delivered, payments and settings changes are disabled.'
            . '</div>';
    }
}

if (!function_exists('demoSensitiveActionBlocked')) {
    /**
     * Refuse a sensitive action while in demo mode.
     * Returns true when the caller should stop processing.
     */
    function demoSensitiveActionBlocked(string $actionLabel): bool
    {
        if (!isDemoEnvironment()) {
            return false;
        }
        error_log('Demo mode blocked action: ' . $actionLabel);
        if (function_exists('setFlashMessage')) {
            setFlashMessage('danger', 'This action ("' . $actionLabel . '") is disabled in the demo environment.');
        }
        return true;
    }
}

if (!function_exists('demoMailSuppressed')) {
    /**
     * True when outbound mail must be suppressed instead of delivered.
     */
    function demoMailSuppressed(): bool
    {
        return isDemoEnvironment();
    }
}
