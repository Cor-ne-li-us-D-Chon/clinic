const fs = require('node:fs');
const path = require('node:path');

function convertMysqlToPostgres(sql) {
  let output = String(sql);
  output = output.replace(/CREATE DATABASE IF NOT EXISTS `[^`]+`[\s\S]*?;\s*\n?/gi, '');
  output = output.replace(/USE `[^`]+`;\s*/gi, '');
  output = output.replace(/DROP DATABASE IF EXISTS `[^`]+`;\s*/gi, '');
  output = output.replace(/SET SQL_MODE[^;]*;\s*/gi, '');
  output = output.replace(/SET AUTOCOMMIT[^;]*;\s*/gi, '');
  output = output.replace(/START TRANSACTION;\s*/gi, 'BEGIN;\n');
  output = output.replace(/COMMIT;\s*/gi, 'COMMIT;\n');
  output = output.replace(/SET time_zone[^;]*;\s*/gi, '');
  output = output.replace(/`([^`]+)`/g, '"$1"');
  output = output.replace(/\bTINYINT\s+UNSIGNED\b/gi, 'SMALLINT');
  output = output.replace(/\bSMALLINT\s+UNSIGNED\b/gi, 'SMALLINT');
  output = output.replace(/\bMEDIUMINT\s+UNSIGNED\b/gi, 'INTEGER');
  output = output.replace(/\bBIGINT\s+UNSIGNED\b/gi, 'BIGINT');
  output = output.replace(/\bINT\s+UNSIGNED\b/gi, 'INTEGER');
  output = output.replace(/\bINTEGER\s+UNSIGNED\b/gi, 'INTEGER');
  output = output.replace(/\bINT\s+NOT\s+NULL\s+AUTO_INCREMENT\b/gi, 'SERIAL NOT NULL');
  output = output.replace(/\bINTEGER\s+NOT\s+NULL\s+AUTO_INCREMENT\b/gi, 'SERIAL NOT NULL');
  output = output.replace(/\bINTEGER\s+NOT\s+NULL\s+SERIAL\b/gi, 'SERIAL');
  output = output.replace(/\bINT\s+NOT\s+NULL\s+SERIAL\b/gi, 'SERIAL');
  output = output.replace(/\bSMALLINT\s+NOT\s+NULL\s+AUTO_INCREMENT\b/gi, 'SMALLSERIAL NOT NULL');
  output = output.replace(/\bDATETIME\b/gi, 'TIMESTAMP');
  output = output.replace(/\bTINYINT\s*\(\s*1\s*\)\s+NOT\s+NULL\s+DEFAULT\s+1\b/gi, 'BOOLEAN NOT NULL DEFAULT TRUE');
  output = output.replace(/\bTINYINT\s*\(\s*1\s*\)\s+NOT\s+NULL\s+DEFAULT\s+0\b/gi, 'BOOLEAN NOT NULL DEFAULT FALSE');
  output = output.replace(/\bTINYINT\s*\(\s*1\s*\)\b/gi, 'BOOLEAN');
  output = output.replace(/\bNOW\(\)/gi, 'CURRENT_TIMESTAMP');
  output = output.replace(/,\s*1,\s*CURRENT_TIMESTAMP\)/gi, ', TRUE, CURRENT_TIMESTAMP)');
  output = output.replace(/\bINSERT\s+IGNORE\s+INTO\b/gi, 'INSERT INTO');
  output = output.replace(/\bDOUBLE\b/gi, 'DOUBLE PRECISION');
  output = output.replace(/\bLONGTEXT\b/gi, 'TEXT');
  output = output.replace(/\bENUM\(([^)]*)\)/gi, 'TEXT');
  output = output.replace(/\bAUTO_INCREMENT\b/gi, 'SERIAL');
  output = output.replace(/\bON\s+UPDATE\s+CURRENT_TIMESTAMP\b/gi, '');
  output = output.replace(/\s+COMMENT\s+'[^']*'/gi, '');
  output = output.replace(/,\s*UNIQUE KEY\s*"([^"]+)"\s*\(([^)]*)\)/gi, ',\n    CONSTRAINT "$1" UNIQUE ($2)');
  output = output.replace(/^\s*UNIQUE KEY\s*"([^"]+)"\s*\(([^)]*)\),?\s*$/gm, '    CONSTRAINT "$1" UNIQUE ($2),');
  output = output.replace(/^\s*(?:KEY|INDEX)\s+(?:"[^"]+"\s*)?\([^)]*\),?\s*$/gm, '');
  output = output.replace(/\)\s+ENGINE=[^;]+;/gi, ');');
  output = output.replace(/,\s*\n\s*,/g, ',\n');
  output = output.replace(/,\s*\n\s*\n\s*\)/g, '\n)');
  output = output.replace(/;\s*$/, ';');
  return `-- PostgreSQL conversion generated from the original MySQL schema.\n\n${output.trim()}\n`;
}

for (const [source, target] of [
  ['clinic_schema.sql', 'clinic_schema.postgresql.sql'],
  ['patient_portal_migration.sql', 'patient_portal_migration.postgresql.sql'],
]) {
  const sourcePath = path.resolve(__dirname, source);
  const targetPath = path.resolve(__dirname, target);
  if (!fs.existsSync(sourcePath)) continue;
  fs.writeFileSync(targetPath, convertMysqlToPostgres(fs.readFileSync(sourcePath, 'utf8')));
  console.log(`Converted ${source} -> ${target}`);
}
