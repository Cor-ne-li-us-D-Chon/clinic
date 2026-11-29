const assert = require('node:assert/strict');
const path = require('node:path');
const { test } = require('node:test');
const express = require('express');
const {
  createImageUpload,
  hasValidImageSignature,
  removeUploadedImage,
  resolveUploadRoot,
  uploadRoot,
} = require('../src/services/uploads');

test('uploads use the configured directory and preserve the local default otherwise', () => {
  const defaultRoot = path.resolve(__dirname, '../../public/uploads');
  const configuredRoot = path.resolve(__dirname, 'persistent-uploads');

  assert.equal(uploadRoot, resolveUploadRoot());
  assert.equal(resolveUploadRoot(configuredRoot), configuredRoot);
  assert.equal(resolveUploadRoot(''), defaultRoot);
});

test('image uploads require a supported destination and positive size limit', () => {
  assert.throws(() => createImageUpload('users', 1024), /Unsupported image upload destination/);
  assert.throws(() => createImageUpload('avatars', 0), /positive integer/);
  assert.throws(() => createImageUpload('avatars', 1024, 'photo', 'optional'), /required flag must be a boolean/);
});

test('image signature validation matches supported file extensions', () => {
  const png = Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]);
  const jpeg = Buffer.from([0xff, 0xd8, 0xff, 0x00]);
  const webp = Buffer.from('RIFF0000WEBP', 'ascii');

  assert.equal(hasValidImageSignature(png, '.png'), true);
  assert.equal(hasValidImageSignature(jpeg, '.jpg'), true);
  assert.equal(hasValidImageSignature(webp, '.webp'), true);
  assert.equal(hasValidImageSignature(png, '.jpg'), false);
  assert.equal(hasValidImageSignature('not a buffer', '.png'), false);
});

test('stored image deletion rejects paths outside the upload directory', () => {
  assert.throws(() => removeUploadedImage('../../outside.jpg'), /outside the upload directory/);
});

test('image upload middleware accepts a matching image signature and stores a safe relative path', async () => {
  const app = express();
  app.post('/avatar', createImageUpload('patients', 1024 * 1024), (req, res) => {
    res.json({ photo: req.uploadedPhoto });
  });
  const server = app.listen(0, '127.0.0.1');
  await new Promise((resolve) => server.once('listening', resolve));

  let uploadedPhoto;
  try {
    const form = new FormData();
    form.append('avatar', new Blob([
      Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]),
    ], { type: 'image/png' }), 'profile.png');
    const response = await fetch(`http://127.0.0.1:${server.address().port}/avatar`, {
      method: 'POST',
      body: form,
    });

    assert.equal(response.status, 200);
    uploadedPhoto = (await response.json()).photo;
    assert.match(uploadedPhoto, /^patients\/[a-f0-9]{32}\.png$/);
  } finally {
    if (uploadedPhoto) await removeUploadedImage(uploadedPhoto);
    await new Promise((resolve, reject) => {
      server.close((error) => (error ? reject(error) : resolve()));
    });
  }
});

test('image upload middleware rejects data that does not match its image extension', async () => {
  const app = express();
  app.post('/avatar', createImageUpload('patients', 1024 * 1024), (req, res) => {
    res.json({ photo: req.uploadedPhoto });
  });
  const server = app.listen(0, '127.0.0.1');
  await new Promise((resolve) => server.once('listening', resolve));

  try {
    const form = new FormData();
    form.append('avatar', new Blob(['not an image'], { type: 'image/png' }), 'fake.png');
    const response = await fetch(`http://127.0.0.1:${server.address().port}/avatar`, {
      method: 'POST',
      body: form,
    });

    assert.equal(response.status, 400);
    assert.deepEqual(await response.json(), { error: 'Uploaded file is not a valid image' });
  } finally {
    await new Promise((resolve, reject) => {
      server.close((error) => (error ? reject(error) : resolve()));
    });
  }
});

test('optional image uploads continue when no file is provided', async () => {
  const app = express();
  app.post('/avatar', createImageUpload('avatars', 1024 * 1024, 'photo', false), (req, res) => {
    res.json({ photo: req.uploadedPhoto || null });
  });
  const server = app.listen(0, '127.0.0.1');
  await new Promise((resolve) => server.once('listening', resolve));

  try {
    const response = await fetch(`http://127.0.0.1:${server.address().port}/avatar`, {
      method: 'POST',
      body: new FormData(),
    });

    assert.equal(response.status, 200);
    assert.deepEqual(await response.json(), { photo: null });
  } finally {
    await new Promise((resolve, reject) => {
      server.close((error) => (error ? reject(error) : resolve()));
    });
  }
});
