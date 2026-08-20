/* jshint esversion: 9, strict: false */
/* globals module, require */
const {test, expect} = require('../../index');

test.beforeEach(async ({craftDashboard}) => {
  await craftDashboard.goTo();
});

const createSlideout = async (page) => {
  await page.evaluate(() => {
    const $trigger = $('<button type="button">Underlying action</button>')
      .css({position: 'fixed', top: '100px', left: '100px'})
      .appendTo(Garnish.$bod);
    const slideout = new Craft.Slideout($('<p>Slideout test</p>'), {
      containerAttributes: {id: 'slideout-transition-test'},
      triggerElement: $trigger,
    });

    window.slideoutTransitionTest = {
      closeCount: 0,
      clickCount: 0,
      slideout,
    };

    $trigger.on('click', () => {
      window.slideoutTransitionTest.clickCount++;
    });
    slideout.on('close', () => {
      window.slideoutTransitionTest.closeCount++;
    });
  });

  await expect
    .poll(() =>
      page.evaluate(() => !window.slideoutTransitionTest.slideout.isOpening)
    )
    .toBe(true);
};

const suppressTransitionEnd = async (page) => {
  await page.evaluate(() => {
    const {slideout} = window.slideoutTransitionTest;

    for (const element of [slideout.$shade[0], slideout.$container[0]]) {
      element.addEventListener(
        'transitionend',
        (event) => event.stopImmediatePropagation(),
        true
      );
    }
  });
};

test.describe('animated transitions', () => {
  test.use({reducedMotion: 'no-preference'});

  test('cleans up after closing normally', async ({page}) => {
    await createSlideout(page);

    await page.evaluate(() => window.slideoutTransitionTest.slideout.close());

    await expect(page.locator('.slideout-shade')).toHaveCSS('display', 'none');
    await expect(
      page.locator('#slideout-transition-test').locator('..')
    ).toHaveClass(/hidden/);
    await expect
      .poll(() => page.evaluate(() => window.slideoutTransitionTest.closeCount))
      .toBe(1);

    await page.waitForTimeout(600);
    expect(
      await page.evaluate(() => window.slideoutTransitionTest.closeCount)
    ).toBe(1);
  });

  test('falls back when transition events are missed', async ({page}) => {
    await createSlideout(page);
    await suppressTransitionEnd(page);

    await page.evaluate(() => window.slideoutTransitionTest.slideout.close());

    await expect(page.locator('.slideout-shade')).toHaveCSS('display', 'none');
    await expect(
      page.locator('#slideout-transition-test').locator('..')
    ).toHaveClass(/hidden/);
    await page.getByRole('button', {name: 'Underlying action'}).click();
    expect(
      await page.evaluate(() => window.slideoutTransitionTest.clickCount)
    ).toBe(1);
    expect(
      await page.evaluate(() => window.slideoutTransitionTest.closeCount)
    ).toBe(1);
  });

  test('cancels stale cleanup when reopened', async ({page}) => {
    await createSlideout(page);
    await suppressTransitionEnd(page);

    await page.evaluate(() => {
      const {slideout} = window.slideoutTransitionTest;
      slideout.close();
      slideout.open();
    });

    await page.waitForTimeout(600);
    await expect(page.locator('.slideout-shade')).toHaveCSS('display', 'block');
    await expect(page.locator('.slideout-shade')).toHaveClass(/so-visible/);
    await expect(
      page.locator('#slideout-transition-test').locator('..')
    ).not.toHaveClass(/hidden/);
    expect(
      await page.evaluate(() => window.slideoutTransitionTest.slideout.isOpen)
    ).toBe(true);
    expect(
      await page.evaluate(() => window.slideoutTransitionTest.closeCount)
    ).toBe(0);
  });
});

test.describe('reduced motion', () => {
  test.use({reducedMotion: 'reduce'});

  test('cleans up immediately without pending transition work', async ({
    page,
  }) => {
    await createSlideout(page);

    await page.evaluate(() => {
      const {slideout} = window.slideoutTransitionTest;
      slideout.close();
      slideout.$shade.trigger('transitionend');
      slideout.$container.trigger('transitionend');
    });

    await page.waitForTimeout(600);
    await expect(page.locator('.slideout-shade')).toHaveCSS('display', 'none');
    await expect(
      page.locator('#slideout-transition-test').locator('..')
    ).toHaveClass(/hidden/);
    expect(
      await page.evaluate(() => window.slideoutTransitionTest.closeCount)
    ).toBe(1);
  });
});
