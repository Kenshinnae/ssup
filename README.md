# SSUP Innovation

Custom WordPress theme and companion plugin by [Yoh Dev](https://yoh-dev.space/). WordPress renders the pages with PHP. Ingredient Finder and News use WordPress React for filtering and pagination. The theme includes compiled assets and runs on standard WordPress hosting without Node.js.

## Installation

1. Install and activate ACF Pro and Fluent Forms in WordPress.
2. Upload [SSUP Core](releases/ssup-core.zip) under **Plugins → Add Plugin** and activate it.
3. Upload [SSUP Innovation](releases/ssup-innovation.zip) under **Appearance → Themes** and activate it.
4. For a new site, import the [Fluent Forms definitions](releases/ssup-fluent-forms.json) and assign the forms under **Pages → Contact Us → Fluent Forms**. Check notification recipients before launch.
5. Configure the front page, page templates, menus and Theme Settings. Save **Settings → Permalinks**.

The packages contain the theme and plugin. To migrate an existing site, transfer its database and Media Library separately. See the [WordPress deployment guide](frontend/README.md) for details.

### Sample requests

Open an ingredient in **Ingredients** and use **Samples on/off** on the **Introduction** header or **Allow sample requests** inside it. Both controls edit the same setting. Click **Update** to save. Existing ingredients accept requests by default.

With a published **Contact Sales** form assigned, **Request Sample** opens the ingredient detail page and its form. Turning requests off removes the card link, sales panel and sample form option for that ingredient. **View Details** stays on the right.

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

Push changes to the SSUP theme, plugin, frontend, packaging scripts or workflow on `main` to deploy. The [publish workflow](.github/workflows/hostinger.yml) builds and checks both packages and updates the public `hostinger` branch when their contents change. A separate GitHub Actions job connects over SSH to trigger the server script and checks the installed release commit. An SSH timeout triggers one retry on a fresh runner. Documentation-only changes skip deployment.

There is no scheduled polling. The host needs Git, tar and PHP CLI. Restrict write access to both branches to trusted maintainers.

**Keep hPanel Git auto-deployment off. Do not run Redeploy against the shared WP directory.** [Hostinger's Git guide](https://www.hostinger.com/support/1583302-how-to-deploy-a-git-repository-in-hostinger/) warns that Git deployment can delete unrelated files in its target. Deploying the entire `main` tree there also creates an unused nested WordPress directory.

### Server setup and recovery

1. Install SSUP Core and SSUP Innovation once and back up the site. Upload [ssup-deploy.sh](scripts/ssup-deploy.sh) beside the domain's `public_html` folder. Keep the script and its state outside the web root.
2. Enable SSH and add a dedicated Ed25519 public key to the hosting account's `~/.ssh/authorized_keys`. Preserve existing entries. Prefix this key on the same line with `restrict,command="/bin/bash /home/ACCOUNT/domains/DOMAIN/ssup-deploy.sh"` and a space. Substitute the account and domain. Update the private server script manually when its code changes.
3. Limit the GitHub environment `ssup-hostinger` to the `main` branch. Store the dedicated private key in `SSUP_SSH_KEY`, the SSH destination (`user@host`) in `SSUP_SSH_TARGET`, the port in `SSUP_SSH_PORT` and the verified Ed25519 known_hosts entry for `[host]:port` in `SSUP_SSH_KNOWN_HOSTS`. Check the server fingerprint against hPanel before trusting it. Remove any old SSUP deployment cron job.
4. Check the Actions run for the release commit. The server keeps it in `.ssup-deploy/current` and logs updates to `.ssup-deploy/deploy.log`. Each deployed directory has an `ssup-release.txt` identifier derived from its file paths and Git blob IDs. Compare it with the same file on the `hostinger` branch to check which package the site serves.
5. To retry, run **Publish SSUP to Hostinger** on `main` from Actions. To roll back, revert the source change on `main` and push. For manual recovery, disable the workflow and wait for active runs to finish. Copies of replaced files are in `.ssup-deploy/backups/` outside the website. Check storage use periodically.

The job accepts regular files only in `themes/ssup-innovation/` and `plugins/ssup-core/`. It checks the build manifest before replacing changed files and installs the manifest last. It never mirrors or cleans the shared `wp-content` directory. Old assets and removed paths remain on the host for separate review. Database content, uploaded media and other plugins are outside this workflow.

Run `bash scripts/test-ssup-deploy.sh` in a checkout with a local `hostinger` branch and PHP CLI to exercise the deployment against a temporary site.
