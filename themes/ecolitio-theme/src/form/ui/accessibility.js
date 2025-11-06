/**
 * Accessibility Utilities Module
 * Helpers for focus trapping, aria roles, keyboard navigation, and screen reader announcements
 * Ensures color contrast compliance and provides skip links functionality
 */

import { getConfig } from '../config.js';

/**
 * Focus management class for accessibility
 */
export class FocusManager {
  /**
   * Create a new FocusManager instance
   */
  constructor() {
    this.trappedElement = null;
    this.focusableElements = [];
    this.firstFocusable = null;
    this.lastFocusable = null;
    this.isActive = false;
  }

  /**
   * Traps focus within a container element
   * @param {HTMLElement} container - Container to trap focus in
   * @returns {boolean} Success status
   */
  trapFocus(container) {
    if (!container) return false;

    this.releaseFocus(); // Clean up any existing trap

    this.trappedElement = container;
    this.isActive = true;

    // Get all focusable elements
    this.focusableElements = this.getFocusableElements(container);
    
    if (this.focusableElements.length === 0) {
      console.warn('No focusable elements found in container');
      return false;
    }

    this.firstFocusable = this.focusableElements[0];
    this.lastFocusable = this.focusableElements[this.focusableElements.length - 1];

    // Add event listeners
    this.addEventListeners();

    // Focus the first element
    this.firstFocusable.focus();

    return true;
  }

  /**
   * Releases focus trap
   */
  releaseFocus() {
    if (this.trappedElement && this.isActive) {
      this.removeEventListeners();
      this.trappedElement = null;
      this.isActive = false;
    }
  }

  /**
   * Gets all focusable elements within a container
   * @param {HTMLElement} container - Container element
   * @returns {Array} Focusable elements
   */
  getFocusableElements(container) {
    const selectors = [
      'a[href]',
      'button:not([disabled])',
      'input:not([disabled])',
      'select:not([disabled])',
      'textarea:not([disabled])',
      '[tabindex]:not([tabindex="-1"])',
      '[contenteditable="true"]'
    ];

    const elements = container.querySelectorAll(selectors.join(', '));
    
    return Array.from(elements).filter(element => {
      return this.isElementVisible(element) && this.isElementTabbable(element);
    });
  }

  /**
   * Checks if element is visible
   * @param {HTMLElement} element - Element to check
   * @returns {boolean} Visibility status
   */
  isElementVisible(element) {
    const style = window.getComputedStyle(element);
    return style.display !== 'none' && 
           style.visibility !== 'hidden' && 
           style.opacity !== '0' &&
           element.offsetWidth > 0 && 
           element.offsetHeight > 0;
  }

  /**
   * Checks if element is tabbable
   * @param {HTMLElement} element - Element to check
   * @returns {boolean} Tabbable status
   */
  isElementTabbable(element) {
    const tabIndex = element.getAttribute('tabindex');
    
    // Elements with tabindex="-1" are not tabbable
    if (tabIndex === '-1') {
      return false;
    }
    
    // If no tabindex, check if element is naturally focusable
    const naturallyFocusable = ['A', 'BUTTON', 'INPUT', 'SELECT', 'TEXTAREA'];
    return naturallyFocusable.includes(element.tagName) || tabIndex !== null;
  }

  /**
   * Adds keyboard event listeners
   */
  addEventListeners() {
    this.keydownHandler = this.handleKeydown.bind(this);
    document.addEventListener('keydown', this.keydownHandler);
  }

  /**
   * Removes keyboard event listeners
   */
  removeEventListeners() {
    if (this.keydownHandler) {
      document.removeEventListener('keydown', this.keydownHandler);
      this.keydownHandler = null;
    }
  }

  /**
   * Handles keyboard navigation
   * @param {KeyboardEvent} event - Keyboard event
   */
  handleKeydown(event) {
    if (!this.isActive) return;

    switch (event.key) {
      case 'Tab':
        this.handleTabNavigation(event);
        break;
      case 'Escape':
        this.handleEscape();
        break;
    }
  }

  /**
   * Handles tab navigation within trap
   * @param {KeyboardEvent} event - Tab event
   */
  handleTabNavigation(event) {
    if (this.focusableElements.length === 0) return;

    if (event.shiftKey) {
      // Shift + Tab (backward)
      if (document.activeElement === this.firstFocusable) {
        event.preventDefault();
        this.lastFocusable.focus();
      }
    } else {
      // Tab (forward)
      if (document.activeElement === this.lastFocusable) {
        event.preventDefault();
        this.firstFocusable.focus();
      }
    }
  }

  /**
   * Handles escape key
   */
  handleEscape() {
    this.releaseFocus();
  }

  /**
   * Gets current status
   * @returns {boolean} Whether focus is currently trapped
   */
  isActive() {
    return this.isActive;
  }
}

/**
 * Screen reader announcement utilities
 */
export const screenReader = {
  /**
   * Announces message to screen readers
   * @param {string} message - Message to announce
   * @param {string} priority - Priority: 'polite' or 'assertive'
   */
  announce(message, priority = 'polite') {
    this.ensureAnnouncementElement();
    
    const element = document.getElementById('sr-announcement');
    if (element) {
      element.setAttribute('aria-live', priority);
      element.textContent = message;
      
      // Clear after announcement
      setTimeout(() => {
        element.textContent = '';
      }, 1000);
    }
  },

  /**
   * Creates announcement element if it doesn't exist
   */
  ensureAnnouncementElement() {
    if (document.getElementById('sr-announcement')) return;

    const element = document.createElement('div');
    element.id = 'sr-announcement';
    element.setAttribute('aria-live', 'polite');
    element.setAttribute('aria-atomic', 'true');
    element.style.cssText = `
      position: absolute;
      width: 1px;
      height: 1px;
      padding: 0;
      margin: -1px;
      overflow: hidden;
      clip: rect(0, 0, 0, 0);
      white-space: nowrap;
      border: 0;
    `;
    
    document.body.appendChild(element);
  }
};

/**
 * Keyboard navigation utilities
 */
export const keyboard = {
  /**
   * Sets up keyboard navigation for a list of elements
   * @param {NodeList|Array} elements - Elements to make keyboard navigable
   * @param {Object} options - Navigation options
   */
  setupListNavigation(elements, options = {}) {
    const {
      orientation = 'vertical', // 'vertical' or 'horizontal'
      loop = true,
      onSelect = null,
      onHover = null
    } = options;

    elements.forEach((element, index) => {
      element.setAttribute('tabindex', index === 0 ? '0' : '-1');
      element.setAttribute('role', 'option');
      element.setAttribute('data-index', index.toString());
    });

    const handleKeydown = (event) => {
      const currentIndex = parseInt(event.target.getAttribute('data-index'));
      let nextIndex;

      switch (event.key) {
        case 'ArrowUp':
        case 'ArrowLeft':
          event.preventDefault();
          nextIndex = currentIndex > 0 ? currentIndex - 1 : (loop ? elements.length - 1 : 0);
          break;
        case 'ArrowDown':
        case 'ArrowRight':
          event.preventDefault();
          nextIndex = currentIndex < elements.length - 1 ? currentIndex + 1 : (loop ? 0 : elements.length - 1);
          break;
        case 'Home':
          event.preventDefault();
          nextIndex = 0;
          break;
        case 'End':
          event.preventDefault();
          nextIndex = elements.length - 1;
          break;
        case 'Enter':
        case ' ':
          event.preventDefault();
          if (onSelect) onSelect(event.target, currentIndex);
          return;
        default:
          return;
      }

      // Update tabindex
      event.target.setAttribute('tabindex', '-1');
      elements[nextIndex].setAttribute('tabindex', '0');
      elements[nextIndex].focus();

      if (onHover) onHover(elements[nextIndex], nextIndex);
    };

    elements.forEach(element => {
      element.addEventListener('keydown', handleKeydown);
    });
  },

  /**
   * Creates keyboard shortcut handler
   * @param {string} combination - Key combination (e.g., 'Ctrl+K')
   * @param {Function} handler - Handler function
   * @returns {Function} Cleanup function
   */
  createShortcut(combination, handler) {
    const keys = combination.toLowerCase().split('+');
    const ctrl = keys.includes('ctrl');
    const alt = keys.includes('alt');
    const shift = keys.includes('shift');
    const key = keys[keys.length - 1];

    const handleKeydown = (event) => {
      const matches = 
        (ctrl ? event.ctrlKey : !event.ctrlKey) &&
        (alt ? event.altKey : !event.altKey) &&
        (shift ? event.shiftKey : !event.shiftKey) &&
        event.key.toLowerCase() === key;

      if (matches) {
        event.preventDefault();
        handler(event);
      }
    };

    document.addEventListener('keydown', handleKeydown);

    return () => {
      document.removeEventListener('keydown', handleKeydown);
    };
  }
};

/**
 * ARIA utilities
 */
export const aria = {
  /**
   * Sets up button group with proper ARIA roles
   * @param {HTMLElement} container - Button group container
   * @param {Object} options - Options
   */
  setupButtonGroup(container, options = {}) {
    const { 
      orientation = 'horizontal',
      labelledby = null,
      describedby = null
    } = options;

    container.setAttribute('role', 'group');
    container.setAttribute('aria-orientation', orientation);

    if (labelledby) {
      container.setAttribute('aria-labelledby', labelledby);
    }

    if (describedby) {
      container.setAttribute('aria-describedby', describedby);
    }

    const buttons = container.querySelectorAll('button, [role="button"]');
    buttons.forEach((button, index) => {
      button.setAttribute('role', 'button');
      
      if (index === 0) {
        button.setAttribute('aria-checked', 'true');
      } else {
        button.setAttribute('aria-checked', 'false');
      }
    });
  },

  /**
   * Updates expanded state
   * @param {HTMLElement} element - Element to update
   * @param {boolean} expanded - Expanded state
   */
  updateExpanded(element, expanded) {
    if (element) {
      element.setAttribute('aria-expanded', expanded.toString());
    }
  },

  /**
   * Updates selected state
   * @param {HTMLElement} element - Element to update
   * @param {boolean} selected - Selected state
   */
  updateSelected(element, selected) {
    if (element) {
      element.setAttribute('aria-selected', selected.toString());
    }
  },

  /**
   * Sets up live region
   * @param {HTMLElement} element - Live region element
   * @param {string} politeness - 'polite' or 'assertive'
   */
  setupLiveRegion(element, politeness = 'polite') {
    if (element) {
      element.setAttribute('aria-live', politeness);
      element.setAttribute('aria-atomic', 'true');
    }
  }
};

/**
 * Color contrast utilities
 */
export const contrast = {
  /**
   * Checks if color contrast meets WCAG standards
   * @param {string} foreground - Foreground color
   * @param {string} background - Background color
   * @param {number} level - WCAG level (2 or 3)
   * @returns {Object} Contrast result
   */
  checkContrast(foreground, background, level = 2) {
    const ratio = this.getContrastRatio(foreground, background);
    const required = level === 3 ? 4.5 : 3; // 3:1 for large text, 4.5:1 for normal text

    return {
      ratio,
      meetsStandard: ratio >= required,
      required,
      level
    };
  },

  /**
   * Gets contrast ratio between two colors
   * @param {string} color1 - First color
   * @param {string} color2 - Second color
   * @returns {number} Contrast ratio
   */
  getContrastRatio(color1, color2) {
    const l1 = this.getLuminance(this.parseColor(color1));
    const l2 = this.getLuminance(this.parseColor(color2));
    
    const lighter = Math.max(l1, l2);
    const darker = Math.min(l1, l2);
    
    return (lighter + 0.05) / (darker + 0.05);
  },

  /**
   * Parses color string to RGB object
   * @param {string} color - Color string
   * @returns {Object} RGB object
   */
  parseColor(color) {
    // Create a temporary element to parse colors
    const temp = document.createElement('div');
    temp.style.color = color;
    document.body.appendChild(temp);
    
    const computed = window.getComputedStyle(temp).color;
    document.body.removeChild(temp);
    
    const match = computed.match(/rgb\((\d+),\s*(\d+),\s*(\d+)\)/);
    if (match) {
      return {
        r: parseInt(match[1]),
        g: parseInt(match[2]),
        b: parseInt(match[3])
      };
    }
    
    return { r: 0, g: 0, b: 0 };
  },

  /**
   * Gets relative luminance of a color
   * @param {Object} rgb - RGB color object
   * @returns {number} Luminance value
   */
  getLuminance(rgb) {
    const { r, g, b } = rgb;
    
    const rsRGB = r / 255;
    const gsRGB = g / 255;
    const bsRGB = b / 255;
    
    const rLinear = rsRGB <= 0.03928 ? rsRGB / 12.92 : Math.pow((rsRGB + 0.055) / 1.055, 2.4);
    const gLinear = gsRGB <= 0.03928 ? gsRGB / 12.92 : Math.pow((gsRGB + 0.055) / 1.055, 2.4);
    const bLinear = bsRGB <= 0.03928 ? bsRGB / 12.92 : Math.pow((bsRGB + 0.055) / 1.055, 2.4);
    
    return 0.2126 * rLinear + 0.7152 * gLinear + 0.0722 * bLinear;
  }
};

/**
 * Skip link utilities
 */
export const skipLinks = {
  /**
   * Creates and inserts skip links
   * @param {Object} options - Skip link options
   */
  create(options = {}) {
    const {
      links = [
        { href: '#main-content', text: 'Skip to main content' },
        { href: '#navigation', text: 'Skip to navigation' },
        { href: '#search', text: 'Skip to search' }
      ]
    } = options;

    const skipNav = document.createElement('nav');
    skipNav.setAttribute('aria-label', 'Skip links');
    skipNav.className = 'skip-nav sr-only focus:not-sr-only focus:absolute focus:top-0 focus:left-0 bg-blue-600 text-white p-2 z-50';
    skipNav.style.cssText = `
      position: absolute;
      top: -40px;
      left: 6px;
      background: #2563eb;
      color: white;
      padding: 8px;
      text-decoration: none;
      z-index: 9999;
      transition: top 0.3s;
    `;

    links.forEach(link => {
      const anchor = document.createElement('a');
      anchor.href = link.href;
      anchor.textContent = link.text;
      anchor.className = 'block mb-1 hover:underline focus:underline';
      skipNav.appendChild(anchor);
    });

    // Make skip nav visible on focus
    skipNav.addEventListener('focusin', () => {
      skipNav.style.top = '6px';
    });

    skipNav.addEventListener('focusout', () => {
      skipNav.style.top = '-40px';
    });

    document.body.insertBefore(skipNav, document.body.firstChild);
  }
};

/**
 * Main accessibility functions
 */

/**
 * Announces message to screen readers
 * @param {string} message - Message to announce
 * @param {string} priority - Priority: 'polite' or 'assertive'
 */
export function announceToScreenReader(message, priority = 'polite') {
  screenReader.announce(message, priority);
}

/**
 * Creates focus trap
 * @param {HTMLElement} container - Container to trap focus in
 * @returns {FocusManager} Focus manager instance
 */
export function createFocusTrap(container) {
  const manager = new FocusManager();
  manager.trapFocus(container);
  return manager;
}

/**
 * Sets up keyboard navigation for container
 * @param {HTMLElement} container - Container element
 * @param {Object} options - Navigation options
 */
export function setupKeyboardNavigation(container, options = {}) {
  const elements = container.querySelectorAll('[role="option"], .keyboard-navigable');
  if (elements.length > 0) {
    keyboard.setupListNavigation(elements, options);
  }
}

/**
 * Validates accessibility of form
 * @param {HTMLFormElement} form - Form element
 * @returns {Object} Validation results
 */
export function validateFormAccessibility(form) {
  const results = {
    hasLabels: true,
    hasErrorAssociations: true,
    hasFieldsetLegend: true,
    missingLabels: [],
    missingErrorAssociations: [],
    missingFieldsetLegends: []
  };

  // Check labels
  const inputs = form.querySelectorAll('input, select, textarea');
  inputs.forEach(input => {
    if (!input.getAttribute('aria-label') && 
        !input.getAttribute('aria-labelledby') && 
        !form.querySelector(`label[for="${input.id}"]`)) {
      results.hasLabels = false;
      results.missingLabels.push(input.name || input.id || 'unnamed input');
    }
  });

  // Check error associations
  const invalidInputs = form.querySelectorAll('[aria-invalid="true"]');
  invalidInputs.forEach(input => {
    if (!input.getAttribute('aria-describedby')) {
      results.hasErrorAssociations = false;
      results.missingErrorAssociations.push(input.name || input.id || 'unnamed input');
    }
  });

  return results;
}

/**
 * Enhances element for screen readers
 * @param {HTMLElement} element - Element to enhance
 * @param {Object} attributes - ARIA attributes
 */
export function enhanceForScreenReader(element, attributes = {}) {
  Object.entries(attributes).forEach(([key, value]) => {
    element.setAttribute(`aria-${key}`, value);
  });
}

export default {
  FocusManager,
  screenReader,
  keyboard,
  aria,
  contrast,
  skipLinks,
  announceToScreenReader,
  createFocusTrap,
  setupKeyboardNavigation,
  validateFormAccessibility,
  enhanceForScreenReader
};