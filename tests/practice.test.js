const assert = require('node:assert/strict');
global.window = { location: { href: 'https://example.test/practice/' }, origin: 'https://example.test' };
const { stepKind, videoSource, mediaChoice, mediaInitial, practiceURL, learnReturnURL, pad } = require('../assets/practice.js');

assert.equal(stepKind({ title: 'Observe', image: 'https://example.test/a.jpg' }), 'Reference image');
assert.equal(stepKind({ title: 'Watch', video: 'https://example.test/a.mp4' }), 'Video demonstration');
assert.equal(stepKind({ title: 'Mixed', image: 'https://example.test/a.jpg', video: 'https://example.test/a.mp4' }), 'Video + image');
assert.equal(stepKind({ title: 'Read', instructions: '<p>Draw</p>' }), 'Instructions');
assert.equal(stepKind({ title: 'Check', checkpoint: 'Done?' }), 'Checkpoint');

assert.deepEqual(videoSource('https://www.youtube.com/watch?v=abc123XYZ'), { type: 'embed', src: 'https://www.youtube-nocookie.com/embed/abc123XYZ' });
assert.deepEqual(videoSource('https://youtu.be/abc123XYZ'), { type: 'embed', src: 'https://www.youtube-nocookie.com/embed/abc123XYZ' });
assert.deepEqual(videoSource('https://vimeo.com/123456789'), { type: 'embed', src: 'https://player.vimeo.com/video/123456789' });
assert.deepEqual(videoSource('https://example.test/clip.mp4'), { type: 'file', src: 'https://example.test/clip.mp4' });
assert.deepEqual(videoSource('javascript:alert(1)'), null);
assert.deepEqual(videoSource('https://example.test/watch'), { type: 'link', src: 'https://example.test/watch' });

const state = { fromLesson: '101', fromStep: 'form-shadow', fromTitle: 'Form Shadow' };
assert.equal(practiceURL('https://example.test/practice/', 501, state, 0), 'https://example.test/practice/?exercise=501&from_lesson=101&from_step=form-shadow&from_title=Form+Shadow');
assert.equal(practiceURL('https://example.test/practice/', 501, state, 2), 'https://example.test/practice/?exercise=501&from_lesson=101&from_step=form-shadow&from_title=Form+Shadow&step=3');
assert.equal(practiceURL('https://example.test/practice/', 502, { fromLesson: '' }, 0), 'https://example.test/practice/?exercise=502');
assert.equal(learnReturnURL({ fromLesson: '101', fromStep: 'form-shadow', learnURL: 'https://example.test/learn/' }), 'https://example.test/learn/?atlas_path=101&atlas_step=form-shadow');
assert.equal(learnReturnURL({ fromLesson: '101', fromStep: '', learnURL: 'https://example.test/learn/' }), 'https://example.test/learn/?atlas_path=101');
assert.equal(learnReturnURL({ fromLesson: '' }), '');
assert.equal(pad(3), '03');
assert.equal(pad(-2), '00');
console.log('Practice client helpers, history URLs and media tests passed');

assert.equal(mediaChoice({}), 'placeholder');
assert.equal(mediaChoice({instructions:'Read'}), 'placeholder');
assert.equal(mediaChoice({image:'https://example.test/a.jpg'}), 'image');
assert.equal(mediaChoice({video:'https://example.test/a.mp4',image:'https://example.test/a.jpg'}), 'video');
assert.equal(mediaChoice({video:'https://example.test/watch'}), 'placeholder');
assert.equal(mediaChoice({video:'javascript:alert(1)'}), 'placeholder');
assert.equal(practiceURL('https://example.test/exercise/test/',501,{fromLesson:''},2,false),'https://example.test/exercise/test/?step=3');

assert.equal(mediaInitial('Prepare the pigment'), 'P');
assert.equal(mediaInitial('  Ébauche'), 'É');
assert.equal(mediaInitial('…'), '•');
assert.equal(mediaInitial('6 steps'), '6');
