export function parseVitalSignsInput(value) {
  if (typeof value !== 'string' || value.trim() === '') return null;

  let parsed;
  try {
    parsed = JSON.parse(value);
  } catch {
    throw new Error('Vital signs must be valid JSON.');
  }

  if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
    throw new Error('Vital signs must be a JSON object.');
  }

  return parsed;
}
