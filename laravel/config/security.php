<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Content Security Policy
    |--------------------------------------------------------------------------
    |
    | The ERP still contains inline bootstrap snippets and inline style
    | attributes, so the policy ships in report-only mode with documented
    | 'unsafe-inline' exceptions. Set CSP_ENFORCE=true once the inline code has
    | been migrated to nonces and the report-only policy shows no violations.
    |
    */
    'csp_enforce' => (bool) env('CSP_ENFORCE', false),
];
