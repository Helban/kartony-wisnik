import { expect, test } from '@playwright/test';

test('forms sent by GET have the same hourly limit as those sent by POST', { tag: '@once' }, async ({ request }) => {
  const statuses = [];
  for (let time = 0; time < 6; time += 1) {
    const answer = await (time % 2 ? request.post('/kontakt', { form: { submitMessage: '1' } }) : request.get('/kontakt?submitMessage=1'));
    statuses.push(answer.status());
  }
  expect(statuses).toEqual([200, 200, 200, 200, 200, 429]);
});

test('a message of a few megabytes does not get in', { tag: '@once' }, async ({ request }) => {
  const answer = await request.post('/kontakt', { form: { message: 'x'.repeat(100_000) } });
  expect(answer.status()).toBe(413);
});
