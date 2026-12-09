<?php

function renderVercelAnalytics(): void
{
    if (getenv('VERCEL') !== '1') {
        return;
    }
    ?>
    <script>
        window.va = window.va || function () { (window.vaq = window.vaq || []).push(arguments); };
    </script>
    <script defer src="/_vercel/insights/script.js"></script>
    <?php
}
