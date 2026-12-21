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

Select the `hostinger` branch for a deployment targeting `public_html/wp-content`. Its root contains only `themes/ssup-innovation` and `plugins/ssup-core`. Confirm the host preserves other files in an existing WordPress installation before deploying. Never empty the live `wp-content` directory.

After rebuilding and committing the release ZIPs and matching source on `main`, run these commands from the project root. Publishing the deployment branch is a separate step from pushing `main`.

```sh
git fetch origin
python3 scripts/prepare-hostinger.py
git push origin hostinger
```
