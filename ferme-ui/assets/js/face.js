(function () {
  'use strict';

  var panels = Array.prototype.slice.call(document.querySelectorAll('[data-face]'));
  if (!panels.length) return;

  var MODEL_URL = 'assets/models/face-api';
  var modelsPromise = null;
  var detectorOptions = null;
  var streams = new WeakMap();

  function status(panel, text, kind) {
    var el = panel.querySelector('[data-face-status]');
    if (!el) return;
    el.textContent = text || '';
    el.classList.remove('ok', 'err');
    if (kind) el.classList.add(kind);
  }

  function busy(panel, on) {
    panel.querySelectorAll('[data-face-enroll],[data-face-start],[data-face-delete]').forEach(function (btn) {
      btn.disabled = !!on;
    });
  }

  function setEnrolled(panel, enrolled) {
    panel.dataset.enrolled = enrolled ? '1' : '0';
    panel.querySelectorAll('[data-face-not-enrolled]').forEach(function (el) { el.hidden = !!enrolled; });
    panel.querySelectorAll('[data-face-enrolled]').forEach(function (el) { el.hidden = !enrolled; });
  }

  function message(err) {
    if (err && err.name) {
      if (err.name === 'NotAllowedError' || err.name === 'SecurityError') {
        return 'Accès à la caméra refusé. Autorisez la caméra dans votre navigateur ou utilisez votre mot de passe.';
      }
      if (err.name === 'NotFoundError' || err.name === 'OverconstrainedError') {
        return 'Aucune caméra détectée sur cet appareil.';
      }
      if (err.name === 'NotReadableError') {
        return 'La caméra est déjà utilisée par une autre application.';
      }
    }
    return (err && err.message) || 'Une erreur est survenue. Réessayez ou utilisez votre mot de passe.';
  }

  function ensureModels() {
    if (!window.faceapi) {
      return Promise.reject(new Error('Le module de reconnaissance faciale n\'a pas pu être chargé. Vérifiez votre connexion puis rechargez la page.'));
    }
    if (!modelsPromise) {
      modelsPromise = Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
        faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
        faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL)
      ]);
      modelsPromise.catch(function () { modelsPromise = null; });
    }
    if (!detectorOptions) {
      detectorOptions = new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.5 });
    }
    return modelsPromise;
  }

  function openCamera(panel) {
    var video = panel.querySelector('[data-face-video]');
    var wrap = panel.querySelector('[data-face-video-wrap]');
    if (!video || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      return Promise.reject(new Error('Votre navigateur ne prend pas en charge la caméra. Utilisez la connexion par mot de passe.'));
    }
    return navigator.mediaDevices.getUserMedia({
      video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
      audio: false
    }).then(function (stream) {
      halt(panel);
      streams.set(panel, stream);
      video.srcObject = stream;
      if (wrap) wrap.hidden = false;
      var stopBtn = panel.querySelector('[data-face-stop]');
      if (stopBtn) stopBtn.hidden = false;
      return video.play().catch(function () {}).then(function () {
        if (video.videoWidth) return video;
        return new Promise(function (resolve) {
          var done = function () { resolve(video); };
          video.addEventListener('loadedmetadata', done, { once: true });
          setTimeout(done, 2000);
        });
      });
    });
  }

  function halt(panel) {
    var stream = streams.get(panel);
    if (stream) {
      stream.getTracks().forEach(function (track) { track.stop(); });
      streams.delete(panel);
    }
    var video = panel.querySelector('[data-face-video]');
    if (video) video.srcObject = null;
    var wrap = panel.querySelector('[data-face-video-wrap]');
    if (wrap) wrap.hidden = true;
    var stopBtn = panel.querySelector('[data-face-stop]');
    if (stopBtn) stopBtn.hidden = true;
  }

  function capture(video) {
    return faceapi
      .detectSingleFace(video, detectorOptions)
      .withFaceLandmarks()
      .withFaceDescriptor()
      .then(function (result) { return result ? Array.from(result.descriptor) : null; });
  }

  function wait(ms) {
    return new Promise(function (resolve) { setTimeout(resolve, ms); });
  }

  function post(url, data) {
    var body = new URLSearchParams();
    Object.keys(data).forEach(function (key) { body.append(key, data[key]); });
    return fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
        'Accept': 'application/json'
      },
      body: body.toString(),
      credentials: 'same-origin'
    }).then(function (res) {
      return res.json().catch(function () {
        throw new Error('Réponse invalide du serveur. Rechargez la page.');
      });
    });
  }

  function enroler(panel) {
    var enrolled = panel.dataset.enrolled === '1';
    var consent = panel.querySelector('[data-face-consent]');
    if (!enrolled && consent && !consent.checked) {
      status(panel, 'Cochez la case de consentement avant d\'activer la reconnaissance faciale.', 'err');
      return;
    }

    busy(panel, true);
    status(panel, 'Chargement du modèle de reconnaissance…');

    ensureModels()
      .then(function () { return openCamera(panel); })
      .then(function (video) {
        status(panel, 'Placez votre visage face à la caméra…');
        var samples = [];
        var deadline = Date.now() + 25000;
        function step() {
          if (samples.length >= 3) return Promise.resolve();
          if (Date.now() > deadline) return Promise.resolve();
          return capture(video).then(function (descriptor) {
            if (descriptor) {
              samples.push(descriptor);
              status(panel, 'Échantillon ' + samples.length + '/3 capturé…', 'ok');
            }
            return wait(450).then(step);
          });
        }
        return step().then(function () {
          if (samples.length < 3) {
            throw new Error('Visage non détecté. Améliorez l\'éclairage et réessayez.');
          }
          var moyenne = new Array(128).fill(0);
          samples.forEach(function (descriptor) {
            for (var i = 0; i < 128; i++) moyenne[i] += descriptor[i];
          });
          for (var i = 0; i < 128; i++) moyenne[i] = moyenne[i] / samples.length;
          return post('index.php?action=face_enroll', {
            csrf_token: panel.dataset.csrf,
            descripteur: JSON.stringify(moyenne)
          });
        }).then(function (res) {
          if (!res.ok) throw new Error(res.error || 'Enregistrement impossible.');
          setEnrolled(panel, true);
          status(panel, 'Visage enregistré. La connexion par visage est active.', 'ok');
        });
      })
      .catch(function (err) { status(panel, message(err), 'err'); })
      .then(function () { halt(panel); busy(panel, false); });
  }

  function supprimer(panel) {
    if (!window.confirm('Désactiver la connexion par visage pour ce compte ?')) return;
    busy(panel, true);
    post('index.php?action=face_delete', { csrf_token: panel.dataset.csrf })
      .then(function (res) {
        if (!res.ok) throw new Error(res.error || 'Suppression impossible.');
        setEnrolled(panel, false);
        var consent = panel.querySelector('[data-face-consent]');
        if (consent) consent.checked = false;
        status(panel, 'Connexion par visage désactivée. Le descripteur a été supprimé.', 'ok');
      })
      .catch(function (err) { status(panel, message(err), 'err'); })
      .then(function () { busy(panel, false); });
  }

  function connecter(panel) {
    busy(panel, true);
    status(panel, 'Chargement du modèle de reconnaissance…');

    ensureModels()
      .then(function () { return openCamera(panel); })
      .then(function (video) {
        status(panel, 'Analyse de votre visage…');
        var deadline = Date.now() + 20000;
        function step() {
          if (Date.now() > deadline) return Promise.resolve(null);
          return capture(video).then(function (descriptor) {
            if (descriptor) return descriptor;
            return wait(400).then(step);
          });
        }
        return step().then(function (descriptor) {
          if (!descriptor) throw new Error('Aucun visage détecté. Rapprochez-vous de la caméra et réessayez.');
          status(panel, 'Vérification…');
          return post('index.php?action=face_login', {
            csrf_token: panel.dataset.csrf,
            descripteur: JSON.stringify(descriptor)
          });
        }).then(function (res) {
          if (res.ok && res.redirect) {
            window.location.href = res.redirect;
            return;
          }
          throw new Error(res.error || 'Visage non reconnu. Réessayez ou utilisez votre mot de passe.');
        });
      })
      .catch(function (err) { status(panel, message(err), 'err'); })
      .then(function () { halt(panel); busy(panel, false); });
  }

  document.addEventListener('click', function (event) {
    var panel = event.target.closest('[data-face]');
    if (!panel) return;

    if (event.target.closest('[data-face-enroll]')) {
      event.preventDefault();
      enroler(panel);
    } else if (event.target.closest('[data-face-start]')) {
      event.preventDefault();
      connecter(panel);
    } else if (event.target.closest('[data-face-delete]')) {
      event.preventDefault();
      supprimer(panel);
    } else if (event.target.closest('[data-face-stop]')) {
      event.preventDefault();
      halt(panel);
      status(panel, 'Caméra arrêtée.');
    }
  });

  window.addEventListener('pagehide', function () {
    panels.forEach(halt);
  });
})();
