# Academics on Hostinger

Use the [release checklist](DEPLOYMENT_CHECKLIST.md) for every update. The repository root contains a separate legacy PHP system. Package only the Laravel app and serve only its public directory. A Git checkout under public_html is unsafe.

From the repository root, run `php scripts/deploy_manifest.php laravel --verify` after building assets. This checks file separation. It cannot validate the active web root, production secrets or database history.

Stop before any database changes until the live schema, migration history, backups and recovery plan are confirmed. Preserve the existing APP_KEY.
