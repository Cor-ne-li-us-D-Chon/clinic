const crypto = require('node:crypto');
const fs = require('node:fs');
const path = require('node:path');
const multer = require('multer');

const defaultUploadRoot = path.resolve(__dirname, '../../../public/uploads');
const uploadRoot = resolveUploadRoot();
const allowedTypes = {
  '.gif': ['image/gif'],
  '.jpeg': ['image/jpeg'],
  '.jpg': ['image/jpeg'],
  '.png': ['image/png'],
  '.webp': ['image/webp'],
};

function createImageUpload(folder, maxSize, fieldName = 'avatar', required = true) {
  if (!['avatars', 'patients', 'doctors'].includes(folder)) {
    throw new Error('Unsupported image upload destination');
  }
  if (!Number.isInteger(maxSize) || maxSize < 1) {
    throw new Error('Image upload size limit must be a positive integer');
  }
  if (typeof fieldName !== 'string' || !/^[a-zA-Z0-9_-]+$/.test(fieldName)) {
    throw new Error('Image upload field name is invalid');
  }
  if (typeof required !== 'boolean') {
    throw new Error('Image upload required flag must be a boolean');
  }

  const storage = multer.diskStorage({
    destination(req, file, callback) {
      const directory = path.join(uploadRoot, folder);
      fs.mkdir(directory, { recursive: true }, (error) => callback(error, directory));
    },
    filename(req, file, callback) {
      const extension = path.extname(file.originalname).toLowerCase();
      callback(null, `${crypto.randomBytes(16).toString('hex')}${extension}`);
    },
  });
  const parser = multer({
    storage,
    limits: { fileSize: maxSize, files: 1 },
    fileFilter(req, file, callback) {
      const extension = path.extname(file.originalname).toLowerCase();
      if (!allowedTypes[extension] || !allowedTypes[extension].includes(file.mimetype)) {
        const error = new Error('Only JPG, PNG, GIF, or WebP images are allowed');
        error.status = 400;
        return callback(error);
      }
      return callback(null, true);
    },
  }).single(fieldName);

  return (req, res, next) => {
    parser(req, res, (error) => {
      if (error) {
        if (error instanceof multer.MulterError) {
          const status = error.code === 'LIMIT_FILE_SIZE' ? 413 : 400;
          return res.status(status).json({
            error: error.code === 'LIMIT_FILE_SIZE'
              ? `Image must be no larger than ${Math.floor(maxSize / 1048576)} MB`
              : 'Image upload is invalid',
          });
        }
        if (error.status === 400) {
          return res.status(400).json({ error: error.message });
        }
        return next(error);
      }
      if (!req.file) {
        return required
          ? res.status(400).json({ error: 'Please select an image to upload' })
          : next();
      }

      fs.promises.readFile(req.file.path)
        .then((contents) => {
          if (!hasValidImageSignature(contents, path.extname(req.file.originalname).toLowerCase())) {
            return removeFile(req.file.path).then(() => {
              res.status(400).json({ error: 'Uploaded file is not a valid image' });
            });
          }
          req.uploadedPhoto = path.posix.join(folder, req.file.filename);
          return next();
        })
        .catch(async (readError) => {
          try {
            await removeFile(req.file.path);
          } catch (cleanupError) {
            console.error('Could not remove invalid uploaded image:', cleanupError);
          }
          return next(readError);
        });
    });
  };
}

function hasValidImageSignature(buffer, extension) {
  if (!Buffer.isBuffer(buffer)) return false;
  if (['.jpg', '.jpeg'].includes(extension)) {
    return buffer.length >= 3 && buffer[0] === 0xff && buffer[1] === 0xd8 && buffer[2] === 0xff;
  }
  if (extension === '.png') {
    return buffer.length >= 8 && buffer.subarray(0, 8).equals(Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]));
  }
  if (extension === '.gif') {
    const signature = buffer.subarray(0, 6).toString('ascii');
    return signature === 'GIF87a' || signature === 'GIF89a';
  }
  if (extension === '.webp') {
    return buffer.length >= 12
      && buffer.toString('ascii', 0, 4) === 'RIFF'
      && buffer.toString('ascii', 8, 12) === 'WEBP';
  }
  return false;
}

function removeUploadedImage(relativePath) {
  if (typeof relativePath !== 'string' || !relativePath) {
    throw new Error('A stored upload path is required');
  }
  const fullPath = path.resolve(uploadRoot, relativePath);
  const relative = path.relative(uploadRoot, fullPath);
  if (!relative || relative.startsWith(`..${path.sep}`) || relative === '..' || path.isAbsolute(relative)) {
    throw new Error('Stored upload path is outside the upload directory');
  }
  return removeFile(fullPath);
}

function removeFile(filePath) {
  return fs.promises.unlink(filePath).catch((error) => {
    if (error.code !== 'ENOENT') throw error;
  });
}

module.exports = {
  createImageUpload,
  hasValidImageSignature,
  removeUploadedImage,
  uploadRoot,
  resolveUploadRoot,
};

function resolveUploadRoot(uploadDirectory = process.env.UPLOAD_DIR) {
  return path.resolve(uploadDirectory || defaultUploadRoot);
}
