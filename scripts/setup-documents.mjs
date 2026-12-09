import fs from 'node:fs/promises';
import path from 'node:path';
import { gzipSync } from 'node:zlib';
import { createHash } from 'node:crypto';

const root = path.resolve(import.meta.dirname, '..');
const models = path.join(root, 'storage/app/private/ocr-models');
await fs.mkdir(models, { recursive: true });
await fs.mkdir(path.join(root, 'public/vendor'), { recursive: true });
const manifest = {};
for (const language of ['vie', 'eng']) {
    const url = `https://raw.githubusercontent.com/tesseract-ocr/tessdata_fast/main/${language}.traineddata`;
    const response = await fetch(url);
    if (!response.ok) throw new Error(`Model download failed: ${language}`);
    const bytes = Buffer.from(await response.arrayBuffer());
    await fs.writeFile(path.join(models, `${language}.traineddata.gz`), gzipSync(bytes));
    manifest[language] = { source: url, sha256: createHash('sha256').update(bytes).digest('hex') };
}
await fs.writeFile(path.join(models, 'manifest.json'), JSON.stringify(manifest, null, 2));
await fs.copyFile(path.join(root, 'node_modules/@techstark/opencv-js/dist/opencv.js'), path.join(root, 'public/vendor/opencv.js'));
console.log('Vietnamese/English OCR models and camera geometry engine installed locally.');
