/** Run after Vite. Only distribute installable theme/plugin files, never the site or its data. */
import { execFileSync } from 'node:child_process';
import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../', import.meta.url));
const releases = join(root, 'releases');
const content = join(root, 'app/public/wp-content');
const dist = join(content, 'themes/ssup-innovation/dist');
const manifest = JSON.parse(readFileSync(join(dist, 'manifest.json'), 'utf8'));
for (const src of ['site.js', 'showcase.js', 'cards.js', 'catalog.css', 'technology.css', 'about.css', 'finder.jsx', 'news.jsx', 'pages.js']) {
  const entry = manifest['src/' + src];
  if (!entry?.isEntry) throw new Error('Missing entry ' + src);
  for (const file of [entry.file, ...(entry.css || []), ...(entry.assets || [])]) {
    if (!file.startsWith('assets/') || !existsSync(resolve(dist, file))) {
      throw new Error('Missing build asset ' + file);
    }
  }
}
mkdirSync(releases, {recursive:true});

function archive(type, folder, paths) {
  const cwd = join(content, type);
  const files = paths.map(path => join(folder, path));
  const zip = execFileSync('zip', ['-Xqr','-', ...files, '-x','*/.*','*/tests/*','*/node_modules/*','*.map'],
    {cwd, maxBuffer:32*1024*1024});
  const out = join(releases, folder + '.zip');
  writeFileSync(out, zip);
  execFileSync('unzip', ['-tq', out]);
  console.log(folder + '.zip', Math.ceil(zip.length / 1024) + ' KiB');
}

archive('themes', 'ssup-innovation', [
  'style.css','theme.json','functions.php','front-page.php','index.php','header.php','footer.php',
  'archive-ssup_ingredient.php','page-our-ingredients.php','single-ssup_ingredient.php','search.php','template-sections.php',
  'page-technology.php','single-ssup_science.php','page-about.php',
  'page-sustainability.php','page-news.php','page-contact.php','page-formulations.php','single-post.php',
  'inc','template-parts','dist','assets/fonts','assets/icons','assets/examples','assets/vendor',
  'assets/editor.css','assets/ingredient-placeholder.svg','assets/section-editor.css','assets/section-editor.js',
]);
archive('plugins', 'ssup-core', ['ssup-core.php','acf-json','assets','includes']);
