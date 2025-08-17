(function (global, factory) {
  if (typeof define === "function" && define.amd) {
    define(['jquery'], factory);
  } else if (typeof exports !== "undefined") {
    factory(require('jquery'));
  } else {
    factory(global.jQuery);
  }
})(this, function ($) {
  "use strict";

  if (!$) {
    console.error("MetisMenu requires jQuery.");
    return;
  }

  const DEFAULTS = {
    toggle: true,
    preventDefault: true,
    activeClass: 'active',
    collapseClass: 'collapse',
    collapseInClass: 'in',
    collapsingClass: 'collapsing',
    triggerElement: 'a',
    parentTrigger: 'li',
    subMenu: 'ul',
    transitionDuration: 350,
    onTransitionStart: null,
    onTransitionEnd: null
  };

  class MetisMenu {
    constructor(element, config = {}) {
      this._element = element;
      this._config = { ...DEFAULTS, ...config };
      this._transitioning = false;
      this._init();
    }

    _init() {
      const { parentTrigger, activeClass, subMenu, triggerElement } = this._config;

      $(this._element)
        .find(`${parentTrigger}.${activeClass}`)
        .has(subMenu)
        .children(subMenu)
        .attr('aria-expanded', true)
        .addClass(`${this._config.collapseClass} ${this._config.collapseInClass}`);

      $(this._element)
        .find(parentTrigger)
        .not(`.${activeClass}`)
        .has(subMenu)
        .children(subMenu)
        .attr('aria-expanded', false)
        .addClass(this._config.collapseClass);

      $(this._element)
        .find(parentTrigger)
        .has(subMenu)
        .children(triggerElement)
        .on('click', (e) => this._onClick(e));
    }

    _onClick(e) {
      const { preventDefault, parentTrigger, triggerElement, subMenu, toggle, onTransitionStart } = this._config;
      if (preventDefault) e.preventDefault();

      const trigger = $(e.currentTarget);
      if (trigger.attr('aria-disabled') === 'true') return;

      const parent = trigger.parent(parentTrigger);
      const menu = parent.children(subMenu);

      parent.hasClass(this._config.activeClass) ? this._hide(menu) : this._show(menu);
      trigger.attr('aria-expanded', parent.hasClass(this._config.activeClass));

      if (toggle) {
        parent.siblings(parentTrigger)
          .removeClass(this._config.activeClass)
          .children(subMenu)
          .attr('aria-expanded', false)
          .removeClass(this._config.collapseInClass)
          .addClass(this._config.collapseClass);
      }

      if (typeof onTransitionStart === "function") {
        onTransitionStart(e);
      }
    }

    _show(element) {
      if (this._transitioning || $(element).hasClass(this._config.collapsingClass)) return;

      const startEvent = $.Event('show.metisMenu');
      $(element).trigger(startEvent);
      if (startEvent.isDefaultPrevented()) return;

      $(element).parent(this._config.parentTrigger).addClass(this._config.activeClass);
      $(element)
        .removeClass(this._config.collapseClass)
        .addClass(this._config.collapsingClass)
        .height(0);

      this._transitioning = true;
      $(element)
        .height(element[0].scrollHeight)
        .one('transitionend', () => {
          $(element)
            .removeClass(this._config.collapsingClass)
            .addClass(`${this._config.collapseClass} ${this._config.collapseInClass}`)
            .height('')
            .attr('aria-expanded', true);

          this._transitioning = false;
          $(element).trigger('shown.metisMenu');
          if (typeof this._config.onTransitionEnd === "function") {
            this._config.onTransitionEnd();
          }
        })
        .emulateTransitionEnd(this._config.transitionDuration);
    }

    _hide(element) {
      if (this._transitioning || !$(element).hasClass(this._config.collapseInClass)) return;

      const startEvent = $.Event('hide.metisMenu');
      $(element).trigger(startEvent);
      if (startEvent.isDefaultPrevented()) return;

      $(element)
        .height($(element).height())[0].offsetHeight; // force reflow
      $(element)
        .addClass(this._config.collapsingClass)
        .removeClass(`${this._config.collapseClass} ${this._config.collapseInClass}`)
        .attr('aria-expanded', false);

      this._transitioning = true;
      $(element)
        .height(0)
        .one('transitionend', () => {
          $(element)
            .removeClass(this._config.collapsingClass)
            .addClass(this._config.collapseClass);
          this._transitioning = false;
          $(element).trigger('hidden.metisMenu');
          if (typeof this._config.onTransitionEnd === "function") {
            this._config.onTransitionEnd();
          }
        })
        .emulateTransitionEnd(this._config.transitionDuration);
    }

    dispose() {
      $(this._element)
        .find(this._config.parentTrigger)
        .has(this._config.subMenu)
        .children(this._config.triggerElement)
        .off('click');
      this._element = null;
      this._config = null;
    }

    static _jQueryInterface(config) {
      return this.each(function () {
        let data = $(this).data('metisMenu');
        const _config = { ...DEFAULTS, ...(typeof config === 'object' && config) };

        if (!data) {
          data = new MetisMenu(this, _config);
          $(this).data('metisMenu', data);
        }

        if (typeof config === 'string') {
          if (typeof data[config] !== 'function') {
            throw new Error(`No method named "${config}"`);
          }
          data[config]();
        }
      });
    }
  }

  $.fn.metisMenu = MetisMenu._jQueryInterface;
  $.fn.metisMenu.Constructor = MetisMenu;
  $.fn.metisMenu.noConflict = function () {
    $.fn.metisMenu = $.fn.metisMenuConstructor;
    return MetisMenu._jQueryInterface;
  };
});
