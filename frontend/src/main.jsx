import React, { useCallback, useEffect, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { Excalidraw, exportToBlob } from '@excalidraw/excalidraw';
import '@excalidraw/excalidraw/index.css';

const boot = window.KANBAN_DRAW || {};

let pendingLibraryHash = '';
try { pendingLibraryHash = window.location.hash; } catch (e) { /* ignore */ }
let libraryImportToken = '';

window.addEventListener('hashchange', function (event) {
  let hash = window.location.hash;
  try {
    if (event && event.newURL) hash = new URL(event.newURL).hash;
  } catch (e) { /* ignore */ }
  runLibraryImport(window.__kanbanExcalidraw, hash);
});

function blobToBase64(blob) {
  return new Promise(function (resolve, reject) {
    const reader = new FileReader();
    reader.onload = function () {
      const result = String(reader.result || '');
      const comma = result.indexOf(',');
      resolve(comma >= 0 ? result.slice(comma + 1) : '');
    };
    reader.onerror = reject;
    reader.readAsDataURL(blob);
  });
}

function loadInitialData() {
  const empty = {
    elements: [],
    appState: { theme: 'dark', viewBackgroundColor: '#ffffff' },
    files: {}
  };
  if (!boot.data) return empty;
  try {
    const parsed = JSON.parse(boot.data);
    if (parsed && Array.isArray(parsed.elements)) {
      return {
        elements: parsed.elements,
        appState: Object.assign({}, parsed.appState || {}, { theme: 'dark', viewBackgroundColor: '#ffffff' }),
        files: parsed.files || {}
      };
    }
  } catch (error) {
    console.warn('Zeichnung konnte nicht geladen werden', error);
  }
  return empty;
}

function sceneSignature(elements) {
  return elements.map(function (element) {
    return [
      element.id,
      element.type,
      element.version,
      element.isDeleted ? 1 : 0,
      element.x,
      element.y,
      element.width,
      element.height,
      element.text || ''
    ].join(',');
  }).join(';');
}

async function importLibraryFromHash(api, hashValue) {
  if (!api || typeof api.updateLibrary !== 'function') return false;
  const hash = typeof hashValue === 'string' ? hashValue : window.location.hash;
  if (!hash || hash === libraryImportToken) return false;
  let params;
  try {
    params = new URLSearchParams(hash.replace(/^#/, ''));
  } catch (e) {
    return false;
  }
  const libUrl = params.get('addLibrary');
  if (!libUrl) return false;
  libraryImportToken = hash;
  const before = document.querySelectorAll('.library-unit, .library-menu-item').length;
  try {
    const response = await fetch(libUrl);
    if (!response.ok) throw new Error('HTTP ' + response.status);
    const blob = await response.blob();
    await api.updateLibrary({
      libraryItems: blob,
      merge: true,
      openLibraryMenu: true,
      defaultStatus: 'published'
    });
    await new Promise(function (resolve) { window.setTimeout(resolve, 900); });
    const after = document.querySelectorAll('.library-unit, .library-menu-item').length;
    if (after > before) {
      try {
        window.history.replaceState(null, '', window.location.pathname + window.location.search);
      } catch (e) { /* ignore */ }
      pendingLibraryHash = '';
      return true;
    }
    return false;
  } catch (error) {
    console.error('Bibliothek konnte nicht geladen werden', error);
    try {
      api.updateScene({ appState: { errorMessage: 'Bibliothek konnte nicht geladen werden. Bitte erneut versuchen.' } });
    } catch (e) { /* ignore */ }
    return false;
  } finally {
    libraryImportToken = '';
  }
}

function runLibraryImport(api, hash) {
  if (!hash) return;
  let attempts = 0;
  function attempt() {
    attempts++;
    importLibraryFromHash(api, hash).then(function (ok) {
      if (!ok && attempts < 4) {
        window.setTimeout(attempt, 1500);
      }
    });
  }
  window.setTimeout(attempt, 500);
}

function DrawApp() {
  const apiRef = useRef(null);
  const [name, setName] = useState(boot.name || 'Zeichnung');
  const nameRef = useRef(name);
  const [status, setStatus] = useState('Bereit');
  const [sketchId, setSketchId] = useState(boot.sketch || null);
  const sketchIdRef = useRef(boot.sketch || null);
  const savingRef = useRef(false);
  const dirtyRef = useRef(false);
  const saveTimerRef = useRef(null);
  const readyRef = useRef(false);
  const lastSavedRef = useRef('');
  const lastNameRef = useRef(boot.name || 'Zeichnung');
  const elementsSigRef = useRef('');
  const initialStateRef = useRef(null);
  if (initialStateRef.current === null) {
    initialStateRef.current = loadInitialData();
    elementsSigRef.current = sceneSignature(initialStateRef.current.elements);
  }

  useEffect(function () {
    nameRef.current = name;
  }, [name]);

  useEffect(function () {
    const timer = window.setTimeout(function () { readyRef.current = true; }, 1200);
    function markReady() { readyRef.current = true; }
    window.addEventListener('pointerdown', markReady, true);
    window.addEventListener('keydown', markReady, true);
    return function () {
      window.clearTimeout(timer);
      window.removeEventListener('pointerdown', markReady, true);
      window.removeEventListener('keydown', markReady, true);
      if (saveTimerRef.current) window.clearTimeout(saveTimerRef.current);
    };
  }, []);

  const collectScene = useCallback(function () {
    const api = apiRef.current;
    if (!api) return null;
    const elements = api.getSceneElements();
    const appState = api.getAppState();
    return {
      elements: elements,
      appState: {
        viewBackgroundColor: appState.viewBackgroundColor,
        gridSize: appState.gridSize,
        currentItemStrokeColor: appState.currentItemStrokeColor,
        currentItemBackgroundColor: appState.currentItemBackgroundColor,
        currentItemFillStyle: appState.currentItemFillStyle,
        currentItemStrokeWidth: appState.currentItemStrokeWidth,
        currentItemStrokeStyle: appState.currentItemStrokeStyle,
        currentItemRoughness: appState.currentItemRoughness,
        currentItemOpacity: appState.currentItemOpacity,
        currentItemFontFamily: appState.currentItemFontFamily,
        currentItemFontSize: appState.currentItemFontSize,
        currentItemTextAlign: appState.currentItemTextAlign,
        currentItemArrowType: appState.currentItemArrowType,
        currentItemRoundness: appState.currentItemRoundness
      },
      files: api.getFiles()
    };
  }, []);

  const doSave = useCallback(async function () {
    const api = apiRef.current;
    if (!api || savingRef.current) return false;
    const scene = collectScene();
    if (!scene) return false;
    const data = JSON.stringify(scene);
    const nameValue = (nameRef.current || 'Zeichnung').slice(0, 80);
    if (data === lastSavedRef.current && sketchIdRef.current && nameValue === lastNameRef.current) {
      dirtyRef.current = false;
      setStatus('Gespeichert');
      return true;
    }

    savingRef.current = true;
    setStatus('Speichert …');
    try {
      let png = null;
      try {
        if (scene.elements.length) {
          const image = await exportToBlob({
            elements: scene.elements,
            appState: Object.assign({}, api.getAppState(), { exportWithDarkMode: false }),
            files: scene.files,
            mimeType: 'image/png',
            exportPadding: 16,
            exportScale: 0.5
          });
          png = await blobToBase64(image);
        }
      } catch (thumbError) {
        console.warn('Vorschau konnte nicht erzeugt werden', thumbError);
      }

      const payload = {
        ticket_id: boot.ticket,
        name: nameValue,
        data: data
      };
      if (sketchIdRef.current) payload.id = sketchIdRef.current;
      if (png) payload.png = png;

      const response = await fetch('api.php?action=sketch.save', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': boot.csrf },
        body: JSON.stringify(payload)
      });
      const result = await response.json();
      if (!response.ok || !result.ok) {
        throw new Error(result.error || 'Fehler beim Speichern');
      }

      sketchIdRef.current = result.id;
      setSketchId(result.id);
      lastSavedRef.current = data;
      lastNameRef.current = nameValue;
      elementsSigRef.current = sceneSignature(scene.elements);
      dirtyRef.current = false;
      setStatus('Gespeichert');
      return true;
    } catch (error) {
      console.error('Speichern fehlgeschlagen', error);
      setStatus('Nicht gespeichert');
      return false;
    } finally {
      savingRef.current = false;
    }
  }, [collectScene]);

  const scheduleSave = useCallback(function () {
    dirtyRef.current = true;
    if (saveTimerRef.current) window.clearTimeout(saveTimerRef.current);
    saveTimerRef.current = window.setTimeout(function () { doSave(); }, 1500);
  }, [doSave]);

  useEffect(function () {
    const timer = window.setInterval(function () {
      if (dirtyRef.current && !savingRef.current) doSave();
    }, 10000);
    return function () { window.clearInterval(timer); };
  }, [doSave]);

  const handleChange = useCallback(function (elements) {
    if (!readyRef.current || savingRef.current) return;
    const sig = sceneSignature(elements);
    if (sig === elementsSigRef.current) return;
    elementsSigRef.current = sig;
    scheduleSave();
  }, [scheduleSave]);

  const handleClose = useCallback(async function () {
    if (saveTimerRef.current) window.clearTimeout(saveTimerRef.current);
    const api = apiRef.current;
    const hasShapes = api ? api.getSceneElements().length > 0 : false;
    const nameChanged = (nameRef.current || 'Zeichnung') !== (boot.name || 'Zeichnung');
    if (dirtyRef.current || hasShapes || nameChanged) {
      const saved = await doSave();
      if (!saved) return;
    }
    window.location.href = 'index.php?view=board&ticket=' + encodeURIComponent(boot.ticket);
  }, [doSave]);

  async function handleDelete() {
    if (!sketchIdRef.current) return;
    if (!window.confirm('Diese Zeichnung wirklich löschen?')) return;
    try {
      const response = await fetch('api.php?action=sketch.delete', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': boot.csrf },
        body: JSON.stringify({ id: sketchIdRef.current })
      });
      const result = await response.json();
      if (!response.ok || !result.ok) throw new Error(result.error || 'Fehler');
      window.location.href = 'index.php?view=board&ticket=' + encodeURIComponent(boot.ticket);
    } catch (error) {
      window.alert(error.message || 'Löschen fehlgeschlagen.');
    }
  }

  return (
    <div className="draw-shell">
      <header className="draw-bar">
        <div className="draw-title">
          <span>Zeichnung</span>
          <span className="draw-ticket">Aufgabe #{boot.ticket}</span>
          <input
            value={name}
            maxLength={80}
            onChange={function (event) {
              setName(event.target.value);
              scheduleSave();
            }}
            aria-label="Name der Zeichnung"
          />
        </div>
        <div className="draw-status">{status}</div>
        <button type="button" className="draw-btn primary" onClick={doSave}>Speichern</button>
        <button type="button" className="draw-btn" onClick={handleClose}>Fertig</button>
        {sketchId ? <button type="button" className="draw-btn danger" onClick={handleDelete}>Löschen</button> : null}
      </header>
      <div className="draw-canvas">
        <div style={{ position: 'absolute', inset: 0 }}>
          <Excalidraw
            excalidrawAPI={function (api) {
              apiRef.current = api;
              window.__kanbanExcalidraw = api;
              runLibraryImport(api, pendingLibraryHash);
            }}
            initialData={initialStateRef.current}
            libraryReturnUrl={window.location.origin + window.location.pathname + '?ticket=' + encodeURIComponent(boot.ticket)}
            theme="dark"
            langCode="de-DE"
            onChange={handleChange}
            UIOptions={{ canvasActions: { loadScene: false } }}
          />
        </div>
      </div>
    </div>
  );
}

createRoot(document.getElementById('drawRoot')).render(<DrawApp />);
