import fs from 'fs';
import path from 'path';
import JSZip from 'jszip';

const sourceDir = path.resolve('blogspud-advanced-seo');
const publicDir = path.resolve('public');
const srcDir = path.resolve('src');

if (!fs.existsSync(publicDir)) {
  fs.mkdirSync(publicDir, { recursive: true });
}

const EXCLUDED_DIRS = new Set(['node_modules', '.git', '.svn', '__MACOSX', 'tests', 'src']);
const EXCLUDED_FILENAMES = new Set(['.DS_Store', 'Thumbs.db', '.gitignore', '.gitattributes', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json']);
const EXCLUDED_EXTENSIONS = new Set(['.scss', '.sass', '.less', '.map', '.po', '.bak', '.log', '.swp', '.swo', '.tmp']);
const BINARY_EXTENSIONS = new Set(['.mo', '.png', '.jpg', '.jpeg', '.gif', '.webp', '.ico', '.woff', '.woff2', '.ttf', '.zip']);

function shouldExclude(entryName, isDir) {
  if (isDir) {
    return EXCLUDED_DIRS.has(entryName);
  }
  if (EXCLUDED_FILENAMES.has(entryName)) {
    return true;
  }
  const ext = path.extname(entryName).toLowerCase();
  return EXCLUDED_EXTENSIONS.has(ext);
}

function getAllFiles(dirPath, arrayOfFiles = []) {
  const entries = fs.readdirSync(dirPath, { withFileTypes: true });

  entries.forEach(entry => {
    if (shouldExclude(entry.name, entry.isDirectory())) {
      return;
    }
    const fullPath = path.join(dirPath, entry.name);
    if (entry.isDirectory()) {
      getAllFiles(fullPath, arrayOfFiles);
    } else {
      arrayOfFiles.push(fullPath);
    }
  });

  return arrayOfFiles;
}

async function buildPluginZip() {
  console.log('Reading files from:', sourceDir);
  const allFiles = getAllFiles(sourceDir).sort();
  console.log(`Found ${allFiles.length} clean distributable files in blogspud-advanced-seo.`);

  const zip = new JSZip();
  const pluginFolder = zip.folder('blogspud-advanced-seo');
  const fileContentsMap = {};

  for (const filePath of allFiles) {
    const relativePath = path.relative(sourceDir, filePath).split(path.sep).join('/');
    const ext = path.extname(filePath).toLowerCase();

    if (BINARY_EXTENSIONS.has(ext)) {
      const buffer = fs.readFileSync(filePath);
      pluginFolder.file(relativePath, buffer);
    } else {
      const content = fs.readFileSync(filePath, 'utf-8');
      pluginFolder.file(relativePath, content);
      fileContentsMap[relativePath] = content;
    }
  }

  // Read plugin version dynamically from main plugin header.
  const mainPluginFile = path.join(sourceDir, 'blogspud-advanced-seo.php');
  let pluginVersion = '2.0.0';
  if (fs.existsSync(mainPluginFile)) {
    const headerContent = fs.readFileSync(mainPluginFile, 'utf-8');
    const versionMatch = headerContent.match(/^\s*\*\s*Version:\s*([0-9A-Za-z.-]+)/m);
    if (versionMatch) {
      pluginVersion = versionMatch[1];
    }
  }

  // Generate ZIP
  console.log(`Generating ZIP buffer for v${pluginVersion}...`);
  const zipBuffer = await zip.generateAsync({
    type: 'nodebuffer',
    compression: 'DEFLATE',
    compressionOptions: { level: 9 }
  });

  const zipPath = path.join(publicDir, 'blogspud-advanced-seo.zip');
  fs.writeFileSync(zipPath, zipBuffer);
  console.log(`Saved ZIP to ${zipPath} (v${pluginVersion}, ${(zipBuffer.length / 1024).toFixed(1)} KB)`);

  // Write TypeScript file mapping
  const tsContent = `// Auto-generated real plugin file contents for WordPress packaging & in-app viewer
export const REAL_PLUGIN_FILES: Record<string, string> = ${JSON.stringify(fileContentsMap, null, 2)};
`;
  const tsPath = path.join(srcDir, 'realPluginContents.ts');
  fs.writeFileSync(tsPath, tsContent, 'utf-8');
  console.log(`Generated ${tsPath} with ${Object.keys(fileContentsMap).length} real files.`);
}

buildPluginZip().catch(err => {
  console.error('Error building plugin zip:', err);
  process.exit(1);
});
