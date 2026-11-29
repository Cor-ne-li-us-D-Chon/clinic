function csvCell(value) {
  let text = value == null ? '' : String(value);
  if (typeof value === 'string' && /^[\u0000-\u0020]*[=+\-@]/.test(value)) {
    text = `'${text}`;
  }
  return `"${text.replace(/"/g, '""')}"`;
}

function csvDocument(headers, rows) {
  return `\uFEFF${[
    headers.map(csvCell).join(','),
    ...rows.map((row) => row.map(csvCell).join(',')),
  ].join('\r\n')}`;
}

module.exports = { csvCell, csvDocument };
