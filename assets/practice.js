(function () {
  'use strict';

  function el(tag, cls, text) {
    const node = document.createElement(tag);
    if (cls) node.className = cls;
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
  }

  function pad(number) {
    return String(Math.max(0, Number(number) || 0)).padStart(2, '0');
  }

  function stepKind(step) {
    const video = !!(step && step.video);
    const image = !!(step && step.image);
    const text = !!(step && step.instructions);
    if (video && image) return 'Video + image';
    if (video) return 'Video demonstration';
    if (image && text) return 'Image + instructions';
    if (image) return 'Reference image';
    if (text) return 'Instructions';
    if (step && step.checkpoint) return 'Checkpoint';
    return 'Step';
  }

  function videoSource(url) {
    if (typeof url !== 'string' || !url.trim()) return null;
    let parsed;
    try { parsed = new URL(url, window.location.href); } catch (err) { return null; }
    if (!['http:', 'https:'].includes(parsed.protocol)) return null;
    const host = parsed.hostname.toLowerCase().replace(/^www\./, '');
    const path = parsed.pathname;
    if (/\.(mp4|m4v|webm|ogv|ogg)$/i.test(path)) return { type: 'file', src: parsed.href };
    if (host === 'youtu.be') {
      const id = path.split('/').filter(Boolean)[0];
      if (id && /^[a-zA-Z0-9_-]{6,}$/.test(id)) return { type: 'embed', src: 'https://www.youtube-nocookie.com/embed/' + id };
    }
    if (host === 'youtube.com' || host === 'youtube-nocookie.com') {
      const id = parsed.searchParams.get('v');
      if (id && /^[a-zA-Z0-9_-]{6,}$/.test(id)) return { type: 'embed', src: 'https://www.youtube-nocookie.com/embed/' + id };
      const shorts = path.match(/^\/(?:embed|shorts)\/([a-zA-Z0-9_-]{6,})/);
      if (shorts) return { type: 'embed', src: 'https://www.youtube-nocookie.com/embed/' + shorts[1] };
    }
    if (host === 'vimeo.com' || host === 'player.vimeo.com') {
      const id = path.match(/(\d{5,})/);
      if (id) return { type: 'embed', src: 'https://player.vimeo.com/video/' + id[1] };
    }
    return { type: 'link', src: parsed.href };
  }

  function learnReturnURL(state) {
    if (!state.fromLesson) return '';
    let base = state.learnURL;
    if (!base) {
      const header = document.querySelector('[data-lx-workspace-header]');
      base = header && header.dataset.learnUrl ? header.dataset.learnUrl : '';
    }
    if (!base) base = (window.location.origin || '') + '/learn/';
    let url;
    try { url = new URL(base, window.location.href); } catch (err) { url = new URL((window.location.origin || '') + '/learn/'); }
    url.searchParams.set('atlas_path', String(state.fromLesson));
    if (state.fromStep) url.searchParams.set('atlas_step', String(state.fromStep));
    return url.href;
  }

  function practiceURL(pageURL, id, state, stepIndex, hasLibrary = true) {
    let url;
    try { url = new URL(pageURL || window.location.href, window.location.href); } catch (err) { url = new URL(window.location.href); }
    if (hasLibrary) url.searchParams.set('exercise', String(id));
    else url.searchParams.delete('exercise');
    if (state && state.fromLesson) {
      url.searchParams.set('from_lesson', String(state.fromLesson));
      if (state.fromStep) url.searchParams.set('from_step', String(state.fromStep));
      if (state.fromTitle) url.searchParams.set('from_title', String(state.fromTitle));
    } else {
      url.searchParams.delete('from_lesson');
      url.searchParams.delete('from_step');
      url.searchParams.delete('from_title');
    }
    if (Number.isInteger(stepIndex) && stepIndex > 0) url.searchParams.set('step', String(stepIndex + 1));
    else url.searchParams.delete('step');
    return url.href;
  }

  function decodeHTML(value) {
    if (typeof value !== 'string') return '';
    return value;
  }

  function mediaChoice(step) {
    const video = videoSource(step && step.video);
    if (video && video.type !== 'link') return 'video';
    if (step && step.image) return 'image';
    return 'placeholder';
  }

  function mediaInitial(title) {
    const match = String(title || '').match(/[\p{L}\p{N}]/u);
    return match ? match[0].toUpperCase() : '•';
  }

  function placeholderNode(title) {
    const backdrop = el('div', 'lx-media-placeholder', mediaInitial(title));
    backdrop.setAttribute('aria-hidden', 'true');
    return backdrop;
  }

  function mediaNode(step) {
    const box = document.createDocumentFragment();
    const video = videoSource(step.video);
    const choice = mediaChoice(step);
    if (choice === 'video') {
      if (video.type === 'file') {
        const player = el('video', 'lx-step-video');
        player.controls = true;
        player.preload = 'metadata';
        player.playsInline = true;
        player.src = video.src;
        if (step.image) player.poster = step.image;
        player.addEventListener('error', () => {
          const link = el('a', 'lx-step-video-link', 'Open video demonstration ↗');
          link.href = video.src; link.target = '_blank'; link.rel = 'noopener';
          player.replaceWith(placeholderNode(step.title), link);
        }, { once: true });
        box.append(player);
      } else {
        const frame = el('iframe', 'lx-step-video lx-step-embed');
        frame.src = video.src;
        frame.title = (step.title || 'Activity') + ' video';
        frame.loading = 'lazy';
        frame.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; web-share';
        frame.allowFullscreen = true;
        box.append(frame);
      }
    } else if (choice === 'image') {
      const img = el('img', 'lx-step-image');
      img.src = step.image;
      img.alt = step.image_alt || '';
      img.loading = 'eager';
      img.decoding = 'async';
      img.addEventListener('error', () => img.replaceWith(placeholderNode(step.title)), { once: true });
      box.append(img);
    } else {
      box.append(placeholderNode(step.title));
    }
    if (video && video.type === 'link') {
      const link = el('a', 'lx-step-video-link', 'Watch video demonstration ↗');
      link.href = video.src; link.target = '_blank'; link.rel = 'noopener';
      box.append(link);
    }
    return box;
  }

  function backLabel(state) {
    if (state.fromLesson) return 'Return to ' + (state.fromTitle || 'lesson');
    return state.hasLibrary ? 'Back to Workshop' : 'Back to Workshop';
  }

  function buildShell(root, state) {
    const data = state.data || {};
    const steps = Array.isArray(data.steps) ? data.steps : [];
    const shell = el('div', 'lx-practice-shell lx-workshop-shell');
    const header = el('header', 'lx-workshop-header');
    const back = el('a', 'lx-practice-back', backLabel(state));
    back.href = state.fromLesson ? learnReturnURL(state) : (state.hasLibrary ? state.pageURL : data.library_url || data.url || '/practice/');
    if (!state.fromLesson && state.hasLibrary) {
      back.addEventListener('click', event => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
        event.preventDefault(); closeWorkspace(root, true);
      });
    }
    const layout = el('div', 'lx-media-layout');
    const main = el('div', 'lx-media-layout__main');
    layout.append(main);
    shell.append(back, layout);
    header.append(el('h1', 'lx-practice-title', data.title || 'Guided activity'));
    const meta = [data.estimated_duration, data.difficulty, steps.length ? steps.length + ' ' + (steps.length === 1 ? 'step' : 'steps') : ''].filter(Boolean);
    if (meta.length) header.append(el('p', 'lx-practice-meta', meta.join(' · ')));
    if (data.short_description) header.append(el('p', 'lx-workshop-description', data.short_description));
    const overview = el('div', 'lx-workshop-overview lx-disclosures');
    [['safety_precautions','Safety precautions'], ['materials','Materials'], ['learning_objective','Learning objective'], ['evaluation_criteria','Evaluation criteria']].forEach(([field,label]) => {
      if (!data[field]) return;
      const details = el('details', 'lx-workshop-details lx-disclosure');
      if (field === 'safety_precautions') details.open = true;
      details.append(el('summary', '', label), el('p','lx-practice-materials',data[field]));
      overview.append(details);
    });
    if (overview.childNodes.length) header.append(overview);
    if (Array.isArray(data.related_terms) && data.related_terms.length) {
      const related = el('p','lx-workshop-related');
      related.append(document.createTextNode('Related: '));
      data.related_terms.forEach((term,i) => {
        if (i) related.append(document.createTextNode(' · '));
        const link = el('a','',term.title); link.href = term.url;
        related.append(link);
      });
      header.append(related);
    }
    const player = el('section', 'lx-workshop-player lx-media-player');
    player.setAttribute('aria-label','Workshop player');
    player.append(el('div', 'lx-step-media lx-media-stage'));
    const controls = el('div','lx-workshop-controls lx-step-nav');
    controls.append(el('span','lx-step-position lx-step-nav__position',steps.length ? 'Step ' + pad(1) + ' / ' + pad(steps.length) : 'No steps'));
    const timeline = el('ol','lx-workshop-timeline lx-practice-steps lx-step-nav__track');
    timeline.setAttribute('aria-label','Activity steps');
    steps.forEach((step,index) => {
      const item = el('li','lx-workshop-marker lx-step-nav__item');
      const button = el('button','lx-practice-step lx-step-nav__marker');
      button.type = 'button';
      button.dataset.stepIndex = String(index);
      button.title = step.title || 'Step ' + (index + 1);
      button.setAttribute('aria-label','Step ' + (index + 1) + ': ' + button.title);
      button.append(el('span','lx-step-number',String(index + 1)));
      button.addEventListener('click', () => goStep(root,index));
      item.append(button); timeline.append(item);
    });
    controls.append(timeline);
    if (typeof player.requestFullscreen === 'function' && document.fullscreenEnabled) {
      const fullscreen = el('button','lx-workshop-fullscreen lx-step-nav__action','⛶');
      fullscreen.type = 'button';
      function syncFullscreen() {
        const label = document.fullscreenElement === player ? 'Exit fullscreen' : 'Fullscreen';
        fullscreen.setAttribute('aria-label', label);
        fullscreen.title = label;
        fullscreen.textContent = document.fullscreenElement === player ? '↙' : '⛶';
      }
      syncFullscreen();
      player.addEventListener('fullscreenchange', syncFullscreen);
      fullscreen.addEventListener('click', async () => {
        try {
          if (document.fullscreenElement === player) await document.exitFullscreen();
          else await player.requestFullscreen();
        } catch (err) { /* native playback remains available */ }
      });
      controls.append(fullscreen);
    }
    const progress = el('div','lx-workshop-progress lx-media-sr-only');
    progress.setAttribute('aria-live','polite');
    controls.append(progress);
    player.append(controls); main.append(player, header);

    const content = el('section','lx-workshop-content');
    content.setAttribute('aria-label','Current step');
    content.append(el('h2','lx-step-heading',''),el('div','lx-step-caption'),el('div','lx-practice-right'));
    if (data.progress && data.progress.available && state.nonce) {
      const completion = el('button','lx-workshop-complete','Mark step as completed');
      completion.type = 'button'; completion.addEventListener('click',() => completeStep(root,state));
      const status = el('p','lx-workshop-progress-status'); status.setAttribute('role','status');
      content.append(completion,status);
    }
    main.append(content);
    const footer = el('footer','lx-navbar lx-practice-nav');
    const prev = el('button','lx-practice-prev','‹ Previous'); prev.type = 'button';
    prev.addEventListener('click',() => goStep(root,state.index - 1));
    const navTitle = el('div','lx-practice-nav-title');
    navTitle.append(el('span','lx-practice-nav-count',''),document.createTextNode(' · '),el('span','lx-practice-nav-current',''));
    const next = el('button','lx-practice-next','Next ›'); next.type = 'button';
    next.addEventListener('click',() => goStep(root,state.index + 1));
    footer.append(prev, navTitle, next); main.append(footer);
    return shell;
  }

  function paintStep(root, state) {
    const shell = root.querySelector('.lx-workshop-shell');
    if (!shell) return;
    const data = state.data || {};
    const steps = Array.isArray(data.steps) ? data.steps : [];
    const total = steps.length;
    state.index = total ? Math.max(0, Math.min(total - 1, state.index)) : 0;
    const step = total ? steps[state.index] : {title:'No steps available'};
    const title = step.title || 'Step ' + (state.index + 1);
    shell.querySelectorAll('.lx-practice-step').forEach((button,i) => {
      const active = i === state.index;
      button.classList.toggle('is-active',active);
      if (active) {
        button.setAttribute('aria-current','step');
        const timeline = shell.querySelector('.lx-workshop-timeline');
        if (timeline && timeline.scrollWidth > timeline.clientWidth && typeof timeline.scrollTo === 'function') {
          const marker = button.getBoundingClientRect(), track = timeline.getBoundingClientRect();
          timeline.scrollTo({left: Math.max(0, timeline.scrollLeft + marker.left - track.left - (track.width - marker.width) / 2), behavior:'auto'});
        }
      } else button.removeAttribute('aria-current');
    });
    const position = shell.querySelector('.lx-step-position');
    if (position) position.textContent = total ? 'Step ' + pad(state.index + 1) + ' / ' + pad(total) : 'No steps';
    shell.querySelector('.lx-step-heading').textContent = title;
    const media = shell.querySelector('.lx-step-media');
    media.replaceChildren(mediaNode({...step, title}));
    const caption = shell.querySelector('.lx-step-caption');
    caption.textContent = [stepKind(step),step.duration ? step.duration + ' min' : ''].filter(Boolean).join(' · ');
    const body = shell.querySelector('.lx-practice-right'); body.replaceChildren();
    if (step.instructions) {
      const text = el('div','lx-step-instructions');
      text.innerHTML = decodeHTML(step.instructions);
      body.append(text);
    }
    if (mediaChoice(step) === 'video' && step.image) {
      const figure = el('figure','lx-workshop-reference');
      const img = el('img',''); img.src = step.image; img.alt = step.image_alt || ''; img.loading = 'lazy';
      figure.append(img); body.append(figure);
    }
    if (step.checkpoint) {
      const callout = el('section','lx-checkpoint');
      callout.append(el('h3','','Before moving on'),el('p','',step.checkpoint)); body.append(callout);
    }
    const prev = shell.querySelector('.lx-practice-prev'), next = shell.querySelector('.lx-practice-next');
    prev.disabled = state.index <= 0; next.disabled = state.index >= total - 1;
    shell.querySelector('.lx-practice-nav-count').textContent = total ? pad(state.index + 1) + ' / ' + pad(total) : '';
    shell.querySelector('.lx-practice-nav-current').textContent = title;
    paintProgress(root,state);
  }

  function paintProgress(root, state) {
    const data = state.data || {};
    const progress = data.progress;
    if (!progress || !progress.available) return;
    const done = new Set(progress.completed || []);
    const total = (data.steps || []).length;
    const status = root.querySelector('.lx-workshop-progress');
    if (status) {
      status.replaceChildren();
      const label = done.size + ' of ' + total + ' steps completed';
      status.append(el('span', '', label));
    }
    root.querySelectorAll('.lx-practice-step').forEach((button, index) => {
      const completed = done.has(index + 1);
      button.classList.toggle('is-completed', completed);
      const number = button.querySelector('.lx-step-number');
      if (number) number.textContent = completed ? '✓' : String(index + 1);
      button.setAttribute('aria-label', 'Step ' + (index + 1) + ': ' + (data.steps[index].title || '') + (completed ? ', completed' : ''));
    });
    const button = root.querySelector('.lx-workshop-complete');
    if (button) {
      button.disabled = !total || done.has(state.index + 1) || !!state.saving;
      button.textContent = done.has(state.index + 1) ? 'Step completed' : 'Mark step as completed';
    }
  }

  async function completeStep(root, state) {
    const data = state.data;
    const index = state.index;
    const step = data && data.steps && data.steps[index];
    if (!step || !step.progress_key || !state.nonce || state.saving) return;
    state.saving = true;
    paintProgress(root, state);
    const report = (message) => {
      const status = root.querySelector('.lx-workshop-progress-status');
      if (state.data === data && status) status.textContent = message;
    };
    try {
      const response = await fetch(state.endpoint + data.id + '/progress', {
        method: 'POST', credentials: 'same-origin', cache: 'no-store',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': state.nonce },
        body: JSON.stringify({ step: index + 1, key: step.progress_key })
      });
      if (!response.ok) throw new Error('Unable to save');
      const progress = await response.json();
      if (!Array.isArray(progress.completed)) throw new Error('Invalid response');
      if (state.data === data) {
        data.progress = progress;
        report('Progress saved.');
      }
    } catch (err) {
      report('Progress was not saved. Reload or try again.');
    } finally {
      state.saving = false;
      paintProgress(root, state);
    }
  }

  function goStep(root, index, push = true) {
    const state = root._lxPractice;
    if (!state || !state.data) return;
    const total = Array.isArray(state.data.steps) ? state.data.steps.length : 0;
    if (!total) return;
    const target = Math.max(0, Math.min(total - 1, Number(index) || 0));
    if (target === state.index) return;
    state.index = target;
    paintStep(root, state);
    if (push && state.currentId) {
      try { history.pushState({ exercise: state.currentId, step: target + 1 }, '', practiceURL(state.pageURL, state.currentId, state, target, state.hasLibrary)); } catch (err) { /* history remains usable */ }
    }
    const workspace = root.querySelector('.lx-practice-workspace');
    if (workspace) workspace.scrollTop = 0;
  }

  function renderWorkspace(root, state) {
    const workspace = root.querySelector('[data-lx-practice-workspace]');
    if (!workspace) return;
    workspace.replaceChildren(buildShell(root, state));
    workspace.hidden = false;
    paintStep(root, state);
    const context = document.querySelector('[data-lx-workspace-header] .lx-workspace-context');
    if (context && state.data && state.data.title) context.textContent = state.data.title;

  }

  function showError(root, state, message) {
    const workspace = root.querySelector('[data-lx-practice-workspace]');
    if (!workspace) return;
    workspace.replaceChildren();
    const box = el('div', 'lx-practice-error');
    box.setAttribute('role', 'alert');
    box.append(el('h1', '', 'This activity is not available.'));
    box.append(el('p', '', message || 'It may be restricted or removed. Try again or return to Workshop.'));
    const actions = el('div', 'lx-practice-error-actions');
    const retry = el('button', 'lx-practice-retry', 'Try again');
    retry.type = 'button';
    retry.addEventListener('click', () => loadExercise(root, state.currentId, state, false));
    const back = el('a', 'lx-practice-back', state.hasLibrary ? 'Back to Workshop' : 'Back to activity');
    back.href = state.pageURL || (state.data && state.data.url) || window.location.href;
    if (state.hasLibrary) {
      back.addEventListener('click', (event) => {
        event.preventDefault();
        closeWorkspace(root, true);
      });
    }
    actions.append(retry, back);
    box.append(actions);
    workspace.append(box);
    workspace.hidden = false;
  }

  function setLibraryVisible(root, visible) {
    const library = root.querySelector('[data-lx-practice-library]');
    const workspace = root.querySelector('[data-lx-practice-workspace]');
    if (library) library.hidden = !visible;
    if (workspace) workspace.hidden = visible;
    root.classList.toggle('is-practice-open', !visible);
  }

  async function loadExercise(root, id, state, push) {
    const numeric = Number(id);
    if (!Number.isFinite(numeric) || numeric <= 0) return;
    if (state.loadController) state.loadController.abort();
    state.loadController = typeof AbortController !== 'undefined' ? new AbortController() : null;
    state.currentId = numeric;
    const requestVersion = state.requestVersion = (state.requestVersion || 0) + 1;
    setLibraryVisible(root, false);
    const workspace = root.querySelector('[data-lx-practice-workspace]');
    if (workspace) {
      workspace.replaceChildren(el('p', 'lx-practice-loading', 'Loading activity…'));
      workspace.setAttribute('aria-busy', 'true');
      workspace.hidden = false;
    }
    if (push && state.hasLibrary) history.pushState({ exercise: numeric }, '', practiceURL(state.pageURL, numeric, state));
    let response;
    try {
      response = await fetch(state.endpoint + numeric + '/workspace', {
        credentials: 'same-origin',
        cache: 'no-store',
        signal: state.loadController ? state.loadController.signal : undefined,
        headers: Object.assign({ Accept: 'application/json' }, state.nonce ? { 'X-WP-Nonce': state.nonce } : {})
      });
    } catch (err) {
      if (state.requestVersion !== requestVersion) return;
      if (workspace) workspace.removeAttribute('aria-busy');
      showError(root, state, 'The activity could not be loaded. Check your connection and try again.');
      return;
    }
    if (state.requestVersion !== requestVersion) return;
    if (!response.ok) {
      if (workspace) workspace.removeAttribute('aria-busy');
      showError(root, state, response.status === 403 ? 'You do not have access to this activity.' : 'The activity could not be loaded.');
      return;
    }
    let data;
    try { data = await response.json(); } catch (err) { data = null; }
    if (state.requestVersion !== requestVersion) return;
    if (!data || typeof data !== 'object' || !data.id) {
      if (workspace) workspace.removeAttribute('aria-busy');
      showError(root, state, 'The activity response was not valid.');
      return;
    }
    if (workspace) workspace.removeAttribute('aria-busy');
    state.data = data;
    const stepCount = Array.isArray(data.steps) ? data.steps.length : 0;
    const pendingStep = Number.isInteger(state.pendingStep) ? state.pendingStep : 0;
    const nextIncomplete = (data.steps || []).findIndex((step, index) => !(data.progress && data.progress.completed || []).includes(index + 1));
    const resume = !push && new URLSearchParams(window.location.search).has('step') ? pendingStep : Math.max(0, nextIncomplete);
    state.index = stepCount ? Math.max(0, Math.min(stepCount - 1, resume)) : 0;
    state.pendingStep = 0;
    renderWorkspace(root, state);
  }

  function closeWorkspace(root, push) {
    const state = root._lxPractice;
    if (!state || !state.hasLibrary) return;
    if (state.loadController) state.loadController.abort();
    state.requestVersion = (state.requestVersion || 0) + 1;
    state.data = null;
    state.currentId = 0;
    state.index = 0;
    if (push) {
      const url = new URL(state.pageURL || window.location.href, window.location.href);
      url.searchParams.delete('exercise');
      url.searchParams.delete('step');
      url.searchParams.delete('from_lesson');
      url.searchParams.delete('from_step');
      url.searchParams.delete('from_title');
      history.pushState({}, '', url.href);
    }
    setLibraryVisible(root, true);
    const context = document.querySelector('[data-lx-workspace-header] .lx-workspace-context');
    if (context) context.textContent = 'Workshop';
    const library = root.querySelector('[data-lx-practice-library]');
    const title = library && library.querySelector('.lx-practice-heading');
    if (title) {
      title.tabIndex = -1;
      title.focus({ preventScroll: true });
    }
  }

  function readContext(root) {
    const params = new URLSearchParams(window.location.search);
    const header = document.querySelector('[data-lx-workspace-header]');
    return {
      nonce: root.dataset.restNonce || '',
      endpoint: root.dataset.endpoint || '/wp-json/lexicon/v1/exercise/',
      pageURL: root.dataset.pageUrl || window.location.href,
      learnURL: root.dataset.learnUrl || (header && header.dataset.learnUrl) || '',
      hasLibrary: !!root.querySelector('[data-lx-practice-library]'),
      fromLesson: params.get('from_lesson') || '',
      fromStep: params.get('from_step') || '',
      fromTitle: params.get('from_title') || '',
      pendingStep: Math.max(0, (Number(params.get('step')) || 1) - 1),
      data: null,
      index: 0,
      currentId: 0
    };
  }

  function boot(root) {
    if (!root || root._lxPractice) return;
    const state = readContext(root);
    root._lxPractice = state;
    const library = root.querySelector('[data-lx-practice-library]');
    if (library) {
      library.querySelectorAll('.lx-media-card__visual img').forEach(img => {
        const removeBroken = () => {
          const card = img.closest('.lx-media-card');
          const title = card && card.querySelector('.lx-media-card__title');
          img.replaceWith(placeholderNode(title ? title.textContent : ''));
        };
        if (img.complete && !img.naturalWidth) removeBroken();
        else img.addEventListener('error', removeBroken, {once: true});
      });
      library.addEventListener('click', (event) => {
        const link = event.target.closest('[data-open-exercise]');
        if (!link || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
        event.preventDefault();
        const id = Number(link.dataset.openExercise);
        if (id > 0) loadExercise(root, id, state, true);
      });
    }
    const seed = root.querySelector('.lx-practice-seed');
    if (seed) {
      try {
        const data = JSON.parse(seed.textContent || '');
        if (data && data.id) {
          state.data = data;
          state.currentId = Number(data.id) || 0;
          const incomplete = (data.steps || []).findIndex((step, index) => !(data.progress && data.progress.completed || []).includes(index + 1));
          state.index = new URLSearchParams(window.location.search).has('step') ? state.pendingStep : Math.max(0, incomplete);
          renderWorkspace(root, state);
        }
      } catch (err) { /* legacy server markup remains usable */ }
    }
    if (state.hasLibrary) {
      const params = new URLSearchParams(window.location.search);
      const id = Number(params.get('exercise') || 0);
      if (id > 0) loadExercise(root, id, state, false);
      else setLibraryVisible(root, true);
    }
    window.addEventListener('popstate', () => {
      if (!state.hasLibrary) {
        if (state.data) goStep(root, Math.max(0, (Number(new URLSearchParams(window.location.search).get('step')) || 1) - 1), false);
        return;
      }
      const next = readContext(root);
      state.fromLesson = next.fromLesson;
      state.fromStep = next.fromStep;
      state.fromTitle = next.fromTitle;
      const params = new URLSearchParams(window.location.search);
      const id = Number(params.get('exercise') || 0);
      if (id > 0) {
        const stepIndex = Math.max(0, (Number(params.get('step')) || 1) - 1);
        if (state.currentId !== id || !state.data) {
          state.pendingStep = stepIndex;
          loadExercise(root, id, state, false);
        } else if (stepIndex !== state.index && state.data) {
          const total = Array.isArray(state.data.steps) ? state.data.steps.length : 0;
          if (total) {
            state.index = Math.max(0, Math.min(total - 1, stepIndex));
            paintStep(root, state);
          }
        }
      } else {
        closeWorkspace(root, false);
      }
    });
  }

  function start() {
    document.querySelectorAll('[data-lx-practice-app]').forEach(boot);
  }

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = { stepKind, videoSource, mediaChoice, mediaInitial, practiceURL, learnReturnURL, pad };
  }
  if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
  }
})();
