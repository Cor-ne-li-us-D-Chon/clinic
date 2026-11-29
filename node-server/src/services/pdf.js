const PDFDocument = require('pdfkit');

function createTablePdf({ title, subtitle, summary = [], columns, rows }) {
  const document = new PDFDocument({
    size: 'A4',
    layout: 'landscape',
    margin: 36,
  });
  const pageWidth = document.page.width;
  const left = document.page.margins.left;
  const right = pageWidth - document.page.margins.right;
  const tableWidth = right - left;
  const weights = columns.map((column) => Math.max(8, Math.min(24, column.label.length)));
  const weightTotal = weights.reduce((sum, weight) => sum + weight, 0);
  const widths = weights.map((weight) => (tableWidth * weight) / weightTotal);
  const rowHeight = 24;

  function drawTableHeader() {
    const y = document.y;
    document.save();
    document.rect(left, y, tableWidth, rowHeight).fill('#e8edf5');
    document.fillColor('#24334d').font('Helvetica-Bold').fontSize(8);
    let x = left;
    columns.forEach((column, index) => {
      document.text(pdfText(column.label).toUpperCase(), x + 5, y + 8, {
        width: widths[index] - 10,
        lineBreak: false,
      });
      x += widths[index];
    });
    document.restore();
    document.y = y + rowHeight;
  }

  function drawPageHeading() {
    document.fillColor('#17263f').font('Helvetica-Bold').fontSize(18).text(pdfText(title), left, 36, {
      width: tableWidth,
      lineBreak: false,
      ellipsis: true,
    });
    document.moveDown(0.35);
    if (subtitle) {
      document.fillColor('#59677c').font('Helvetica').fontSize(9).text(pdfText(subtitle), {
        width: tableWidth,
      });
      document.moveDown(0.35);
    }
    if (summary.length) {
      document.fillColor('#34445e').font('Helvetica-Bold').fontSize(9).text(
        summary.map(pdfText).join('  |  '),
        { width: tableWidth },
      );
      document.moveDown(0.5);
    }
    drawTableHeader();
  }

  document.on('pageAdded', drawPageHeading);
  drawPageHeading();

  if (rows.length === 0) {
    document.moveDown(0.6);
    document.fillColor('#59677c').font('Helvetica').fontSize(10).text('No data available for this report.');
  } else {
    rows.forEach((row, rowIndex) => {
      if (document.y + rowHeight > document.page.height - document.page.margins.bottom) {
        document.addPage();
      }

      const y = document.y;
      if (rowIndex % 2 === 1) {
        document.save();
        document.rect(left, y, tableWidth, rowHeight).fill('#f8f9fb');
        document.restore();
      }
      document.save();
      document.strokeColor('#dce2eb').lineWidth(0.5)
        .moveTo(left, y + rowHeight).lineTo(right, y + rowHeight).stroke();
      document.fillColor('#263449').font('Helvetica').fontSize(8);
      let x = left;
      columns.forEach((column, index) => {
        const text = fitText(document, pdfText(row[column.key]), widths[index] - 10);
        document.text(text, x + 5, y + 8, {
          width: widths[index] - 10,
          lineBreak: false,
        });
        x += widths[index];
      });
      document.restore();
      document.y = y + rowHeight;
    });
  }

  return document;
}

function pdfText(value) {
  const text = value instanceof Date ? value.toISOString().slice(0, 10) : String(value ?? '—');
  return text
    .replace(/\r?\n/g, ' ')
    .normalize('NFKD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[^\x20-\xff]/g, '?');
}

function fitText(document, value, width) {
  if (document.widthOfString(value) <= width) return value;
  let text = value;
  while (text.length > 1 && document.widthOfString(`${text}...`) > width) {
    text = text.slice(0, -1);
  }
  return `${text}...`;
}

module.exports = { createTablePdf };
