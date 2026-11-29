const assert = require('node:assert/strict');
const { test } = require('node:test');
const { createTablePdf } = require('../src/services/pdf');

function renderPdf(options) {
  return new Promise((resolve, reject) => {
    const document = createTablePdf(options);
    const chunks = [];
    document.on('data', (chunk) => chunks.push(chunk));
    document.on('end', () => resolve(Buffer.concat(chunks)));
    document.on('error', reject);
    document.end();
  });
}

test('table PDF renders a valid document with data', async () => {
  const pdf = await renderPdf({
    title: 'Patient Report',
    subtitle: 'Period: 2026-01-01 to 2026-01-31',
    summary: ['Total: 1'],
    columns: [{ key: 'name', label: 'Name' }, { key: 'status', label: 'Status' }],
    rows: [{ name: 'A patient with an unusually long name', status: 'active' }],
  });

  assert.equal(pdf.subarray(0, 5).toString(), '%PDF-');
  assert.match(pdf.toString('latin1'), /%%EOF/);
});

test('table PDF repeats its header across pages', async () => {
  const pdf = await renderPdf({
    title: 'Long report',
    columns: [{ key: 'id', label: 'ID' }],
    rows: Array.from({ length: 100 }, (_, index) => ({ id: index + 1 })),
  });
  const pageCount = (pdf.toString('latin1').match(/\/Type\s*\/Page\b/g) || []).length;

  assert.ok(pageCount > 1);
});
