import { createWorker } from 'tesseract.js';
import path from 'node:path';
import fs from 'node:fs';

const root = path.resolve(import.meta.dirname, '..');
const models = path.join(root, 'storage/app/private/ocr-models');
// All model/core/worker files are local. No applicant image is sent to an external service.
let worker;
try {
    for (const language of ['vie', 'eng']) {
        if (!fs.existsSync(path.join(models, `${language}.traineddata.gz`))) throw new Error('OCR models missing');
    }
    worker = await createWorker('vie+eng', 1, { langPath: models, cachePath: models, cacheMethod: 'none', gzip: true,
        errorHandler: () => {} });
    await worker.setParameters({ tessedit_pageseg_mode: '6', preserve_interword_spaces: '1' });
    const { data } = await worker.recognize(process.argv[2]);
    process.stdout.write(JSON.stringify({ text: data.text, confidence: data.confidence }));
} catch {
    process.stderr.write('Local OCR unavailable');
    process.exitCode = 1;
} finally { if (worker) await worker.terminate(); }
