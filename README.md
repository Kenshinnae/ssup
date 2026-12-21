# SSUP Innovation

Custom WordPress theme and companion plugin by [Yoh Dev](https://yoh-dev.space/). WordPress renders the pages with PHP. Ingredient Finder and News use WordPress React for filtering and pagination. The theme includes compiled assets and runs on standard WordPress hosting without Node.js.

## Installation

1. Install and activate ACF Pro and Fluent Forms in WordPress.
2. Upload [SSUP Core](releases/ssup-core.zip) under **Plugins → Add Plugin** and activate it.
3. Upload [SSUP Innovation](releases/ssup-innovation.zip) under **Appearance → Themes** and activate it.
4. For a new site, import the [Fluent Forms definitions](releases/ssup-fluent-forms.json) and assign the forms under **Pages → Contact Us → Fluent Forms**. Check notification recipients before launch.
5. Configure the front page, page templates, menus and Theme Settings. Save **Settings → Permalinks**.

The packages contain the theme and plugin. To migrate an existing site, transfer its database and Media Library separately. See the [WordPress deployment guide](frontend/README.md) for details.

## Development

- [Theme](app/public/wp-content/themes/ssup-innovation/) contains the shared templates, styles and built assets.
- [SSUP Core](app/public/wp-content/plugins/ssup-core/) registers the content types, ACF fields and form integrations.
- [Frontend](frontend/src/) contains Vite entry points and interactive components.
- [Scripts](scripts/) contains packaging, local sample data and browser checks. Run content seeders only on a disposable local site.

To rebuild the theme assets and both installable ZIP files, run the following from the project root with Node.js and the zip and unzip utilities installed.

```sh
cd frontend
npm ci
npm run package
```

Use `npm run dev` in `frontend` to rebuild assets when source files change.

## Hostinger

Push to `main` to deploy. The [publish workflow](.github/workflows/hostinger.yml) builds the frontend, validates the packages and updates the `hostinger` branch when its contents change. A private cron job on the host checks this public release branch once a minute. The host needs no Node.js installation or GitHub credentials. Restrict write access to both branches to trusted maintainers.

**Keep hPanel Git auto-deployment off. Do not run Redeploy against the shared WP directory.** [Hostinger's Git guide](https://www.hostinger.com/support/1583302-how-to-deploy-a-git-repository-in-hostinger/) warns that Git deployment can delete unrelated files in its target. Deploying the entire `main` tree there also creates an unused nested WordPress directory.

### Server setup and recovery

1. Install SSUP Core and SSUP Innovation once and back up the site. Upload [ssup-deploy.sh](scripts/ssup-deploy.sh) beside the domain's `public_html` folder. Keep the script and its state outside the web root.
2. Schedule a custom [cron job](https://www.hostinger.com/support/1583465-how-to-set-up-a-cron-job-at-hostinger/) every minute (`* * * * *`) with `/bin/bash /home/ACCOUNT/domains/DOMAIN/ssup-deploy.sh`. Replace ACCOUNT and DOMAIN with the hosting account and site. The script requires Git, tar and PHP CLI. Replace the server copy manually when changing the deployment script itself.
3. Verify the GitHub Actions run and the cron output. The deployed commit is in `.ssup-deploy/current` and successful changes appear in `.ssup-deploy/deploy.log`. To pause updates, disable this cron job.
4. To roll back, revert the change on `main` and push. For manual recovery, pause the job first. Copies of replaced files are in `.ssup-deploy/backups/` outside the website. Check storage use periodically.

The job accepts regular files only in `themes/ssup-innovation/` and `plugins/ssup-core/`. It checks the build manifest before replacing changed files and installs the manifest last. It never mirrors or cleans the shared `wp-content` directory. Old assets and removed paths remain on the host for separate review. Database content, uploaded media and other plugins are outside this workflow.

Run `bash scripts/test-ssup-deploy.sh` in a checkout with a local `hostinger` branch and PHP CLI to exercise the deployment against a temporary site.
