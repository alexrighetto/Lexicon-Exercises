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

  function practiceURL(pageURL, id, state, stepIndex) {
    let url;
    try { url = new URL(pageURL || window.location.href, window.location.href); } catch (err) { url = new URL(window.location.href); }
    url.searchParams.set('exercise', String(id));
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

  function mediaNode(step) {
    const box = document.createDocumentFragment();
    const video = videoSource(step.video);
    if (video) {
      if (video.type === 'file') {
        const player = el('video', 'lx-step-video');
        player.controls = true;
        player.preload = 'metadata';
        player.playsInline = true;
        player.src = video.src;
        box.append(player);
      } else if (video.type === 'embed') {
        const frame = el('iframe', 'lx-step-video lx-step-embed');
        frame.src = video.src;
        frame.title = (step.title || 'Exercise') + ' video';
        frame.loading = 'lazy';
        frame.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
        frame.allowFullscreen = true;
        box.append(frame);
      } else {
        const link = el('a', 'lx-step-video-link', 'Watch video demonstration ↗');
        link.href = video.src;
        link.target = '_blank';
        link.rel = 'noopener';
        box.append(link);
      }
    }
    if (step.image) {
      const figure = el('figure', 'lx-step-figure');
      const img = el('img', 'lx-step-image');
      img.src = step.image;
      img.alt = step.image_alt || '';
      img.loading = 'eager';
      img.decoding = 'async';
      figure.append(img);
      box.append(figure);
    }
    if (!video && !step.image) {
      const content = el('div', 'lx-step-text');
      if (step.instructions) content.innerHTML = decodeHTML(step.instructions);
      else content.append(el('p', '', 'Follow the instructions for this step.'));
      box.append(content);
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
    const shell = el('div', 'lx-practice-shell');
    shell.dataset.lxResizable = 'practice';

    const left = el('aside', 'lx-practice-left lx-panel');
    left.setAttribute('aria-label', 'Activity steps');
    const back = el('a', 'lx-practice-back', backLabel(state));
    if (state.fromLesson) back.href = learnReturnURL(state);
    else back.href = state.pageURL || data.url || '#';
    if (!state.fromLesson && state.hasLibrary) {
      back.addEventListener('click', (event) => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
        event.preventDefault();
        closeWorkspace(root, true);
      });
    }
    left.append(back);
    left.append(el('h1', 'lx-practice-title', data.title || 'Guided activity'));
    const meta = [];
    if (data.estimated_duration) meta.push(data.estimated_duration);
    if (steps.length) meta.push(steps.length + ' ' + (steps.length === 1 ? 'step' : 'steps'));
    if (meta.length) left.append(el('p', 'lx-practice-meta', meta.join(' · ')));
    const list = el('ol', 'lx-practice-steps');
    steps.forEach((step, index) => {
      const item = el('li');
      const button = el('button', 'lx-practice-step');
      button.type = 'button';
      button.dataset.stepIndex = String(index);
      button.append(el('span', 'lx-step-number', pad(index + 1)));
      const copy = el('span', 'lx-step-copy');
      copy.append(el('span', 'lx-step-title', step.title || ('Step ' + (index + 1))));
      copy.append(el('span', 'lx-step-kind', stepKind(step)));
      button.append(copy);
      button.addEventListener('click', () => goStep(root, index));
      item.append(button);
      list.append(item);
    });
    left.append(list);
    const foot = el('div', 'lx-panel-foot');
    foot.append(el('span', 'lx-step-count', steps.length ? 'Step ' + pad(1) + ' / ' + pad(steps.length) : 'No steps'));
    const progress = el('div', 'lx-workshop-progress');
    progress.setAttribute('aria-live', 'polite');
    left.append(foot, progress);

    const splitLeft = el('div', 'lx-splitter');
    splitLeft.setAttribute('role', 'separator');
    splitLeft.setAttribute('aria-orientation', 'vertical');
    splitLeft.setAttribute('aria-label', 'Resize step sequence');
    splitLeft.tabIndex = 0;
    splitLeft.dataset.resize = 'left';

    const center = el('main', 'lx-practice-center lx-panel');
    const topline = el('div', 'lx-step-topline');
    topline.append(el('span', 'lx-step-position', steps.length ? 'Step ' + pad(1) + ' / ' + pad(steps.length) : 'Guided activity'));
    const mobileLabel = el('label', 'lx-practice-mobile-steps-wrap', 'Step');
    const mobileSelect = el('select', 'lx-practice-mobile-steps');
    mobileSelect.setAttribute('aria-label', 'Choose activity step');
    steps.forEach((step, index) => {
      const option = el('option', '', pad(index + 1) + '. ' + (step.title || 'Step ' + (index + 1)));
      option.value = String(index);
      mobileSelect.append(option);
    });
    mobileSelect.addEventListener('change', () => goStep(root, Number(mobileSelect.value)));
    mobileLabel.append(mobileSelect);
    topline.append(mobileLabel);
    center.append(topline);
    center.append(el('h2', 'lx-step-heading', ''));
    const media = el('div', 'lx-step-media');
    center.append(media);
    const caption = el('div', 'lx-step-caption');
    center.append(caption);
    if (data.progress && data.progress.available && state.nonce) {
      const completion = el('button', 'lx-workshop-complete', 'Mark step as completed');
      completion.type = 'button';
      completion.addEventListener('click', () => completeStep(root, state));
      const status = el('p', 'lx-workshop-progress-status');
      status.setAttribute('role', 'status');
      center.append(completion, status);
    }

    const splitRight = el('div', 'lx-splitter');
    splitRight.setAttribute('role', 'separator');
    splitRight.setAttribute('aria-orientation', 'vertical');
    splitRight.setAttribute('aria-label', 'Resize instructions');
    splitRight.tabIndex = 0;
    splitRight.dataset.resize = 'right';

    const right = el('aside', 'lx-practice-right lx-panel');
    right.setAttribute('aria-label', 'Step instructions and checkpoint');

    shell.append(left, splitLeft, center, splitRight, right);
    const footer = el('footer', 'lx-navbar lx-practice-nav');
    const prev = el('button', 'lx-practice-prev');
    prev.type = 'button';
    prev.append(el('span', '', '‹ Previous'));
    prev.firstChild.setAttribute('aria-hidden', 'true');
    prev.addEventListener('click', () => goStep(root, state.index - 1));
    const navTitle = el('div', 'lx-practice-nav-title');
    navTitle.append(el('span', 'lx-practice-nav-count', ''), document.createTextNode(' · '), el('span', 'lx-practice-nav-current', ''));
    const next = el('button', 'lx-practice-next');
    next.type = 'button';
    next.append(document.createTextNode('Next '));
    const arrow = el('span', '', '›');
    arrow.setAttribute('aria-hidden', 'true');
    next.append(arrow);
    next.addEventListener('click', () => goStep(root, state.index + 1));
    footer.append(prev, navTitle, next);
    shell.append(footer);
    return shell;
  }

  function paintStep(root, state) {
    const shell = root.querySelector('.lx-practice-shell');
    if (!shell) return;
    const data = state.data || {};
    const steps = Array.isArray(data.steps) ? data.steps : [];
    const total = steps.length;
    const index = Math.max(0, Math.min(total - 1, state.index));
    state.index = total ? index : 0;
    const step = total ? steps[state.index] : { title: 'No steps available', instructions: '', checkpoint: '' };
    const title = step.title || (total ? 'Step ' + (state.index + 1) : 'No steps available');
    shell.querySelectorAll('.lx-practice-step').forEach((button, i) => {
      const active = i === state.index;
      button.classList.toggle('is-active', active);
      if (active) button.setAttribute('aria-current', 'step');
      else button.removeAttribute('aria-current');
    });
    const count = shell.querySelector('.lx-step-count');
    if (count) count.textContent = total ? 'Step ' + pad(state.index + 1) + ' / ' + pad(total) : 'No steps';
    const position = shell.querySelector('.lx-step-position');
    if (position) position.textContent = total ? 'Step ' + pad(state.index + 1) + ' / ' + pad(total) : 'Guided activity';
    const select = shell.querySelector('.lx-practice-mobile-steps');
    if (select) select.value = String(state.index);
    const heading = shell.querySelector('.lx-step-heading');
    if (heading) heading.textContent = title;
    const media = shell.querySelector('.lx-step-media');
    if (media) {
      media.replaceChildren();
      media.append(mediaNode(step));
    }
    const caption = shell.querySelector('.lx-step-caption');
    if (caption) {
      caption.replaceChildren();
      if (step.image || step.video) {
        caption.append(el('span', '', stepKind(step)), document.createTextNode(' · ' + (data.title || '')));
      }
    }
    const right = shell.querySelector('.lx-practice-right');
    if (right) {
      right.replaceChildren();
      [['learning_objective', 'Learning Objective'], ['safety_precautions', 'Safety Precautions']].forEach(([field, label]) => {
        if (!data[field]) return;
        const section = el('section', 'lx-practice-section');
        section.append(el('h2', '', label), el('p', 'lx-practice-materials', data[field]));
        right.append(section);
      });
      if (step.instructions) {
        const section = el('section', 'lx-practice-section');
        section.append(el('h2', '', 'Instructions'));
        const body = el('div', 'lx-step-instructions');
        body.innerHTML = decodeHTML(step.instructions);
        section.append(body);
        right.append(section);
      }
      if (data.materials) {
        const section = el('section', 'lx-practice-section');
        section.append(el('h2', '', 'Materials'));
        section.append(el('p', 'lx-practice-materials', data.materials));
        right.append(section);
      }
      if (data.evaluation_criteria) {
        const section = el('section', 'lx-practice-section');
        section.append(el('h2', '', 'Evaluation Criteria'), el('p', 'lx-practice-materials', data.evaluation_criteria));
        right.append(section);
      }
      if (step.checkpoint) {
        const callout = el('section', 'lx-checkpoint');
        callout.append(el('h2', '', 'Before moving on'), el('p', '', step.checkpoint));
        right.append(callout);
      }
      if (step.duration) {
        const duration = el('p', 'lx-step-duration', 'Suggested time: ' + step.duration + ' min');
        right.append(duration);
      }
      if (!right.childNodes.length) right.append(el('p', 'lx-practice-empty-step', 'Complete this step, then continue.'));
    }
    const prev = shell.querySelector('.lx-practice-prev');
    const next = shell.querySelector('.lx-practice-next');
    if (prev) prev.disabled = state.index <= 0;
    if (next) next.disabled = state.index >= total - 1;
    const navCount = shell.querySelector('.lx-practice-nav-count');
    const navCurrent = shell.querySelector('.lx-practice-nav-current');
    if (navCount) navCount.textContent = total ? pad(state.index + 1) + ' / ' + pad(total) : '';
    if (navCurrent) navCurrent.textContent = title;
    paintProgress(root, state);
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
      const meter = el('progress', 'lx-workshop-meter');
      meter.max = Math.max(1, total);
      meter.value = done.size;
      meter.setAttribute('aria-label', label);
      status.append(el('span', '', label), meter);
    }
    root.querySelectorAll('.lx-practice-step').forEach((button, index) => {
      const completed = done.has(index + 1);
      button.classList.toggle('is-completed', completed);
      const number = button.querySelector('.lx-step-number');
      if (number) number.textContent = completed ? '✓' : pad(index + 1);
      if (completed) button.setAttribute('aria-label', (data.steps[index].title || 'Step ' + (index + 1)) + ', completed');
      else button.removeAttribute('aria-label');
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
      try { history.pushState({ exercise: state.currentId, step: target + 1 }, '', practiceURL(state.pageURL, state.currentId, state, target)); } catch (err) { /* history remains usable */ }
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
    if (window.LexiconWorkspace && typeof window.LexiconWorkspace.initResizable === 'function') {
      window.LexiconWorkspace.initResizable(workspace.querySelector('.lx-practice-shell'));
    }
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
      if (!state.hasLibrary) return;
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
    module.exports = { stepKind, videoSource, practiceURL, learnReturnURL, pad };
  }
  if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
  }
})();
