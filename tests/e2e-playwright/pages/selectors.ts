export const Selectors = {
  login: {
    emailField: '#user_login',
    passwordField: '#user_pass',
    submit: '#wp-submit',
    dashboardLoaded: '#wpadminbar',
  },

  wpAdmin: {
    menuRoot: '#toplevel_page_wedocs',
    menuLabel: '#toplevel_page_wedocs .wp-menu-name',
    menuIcon: '#toplevel_page_wedocs .wp-menu-image',
    submenuLink: (label: string) => `#toplevel_page_wedocs a:has-text("${label}")`,
    notice: '.notice, .updated, .error',
  },

  // The admin app. These are test ids for getByTestId(). One that repeats ends
  // with the ID of its record.
  admin: {
    title: 'wedocs-admin-title',
    search: 'wedocs-admin-search',
    empty: 'wedocs-empty',
    showAll: 'wedocs-show-all',
    column: /^wedocs-column-/,
    card: /^wedocs-card-(?!menu-|drag-)/,
    cardMenu: /^wedocs-card-menu-/,
    // An entry of the menu that is open.
    action: (name: string) => `wedocs-action-${name}`,
    // The form that is open.
    form: 'wedocs-form',
    field: (name: string) => `wedocs-form-${name}`,
    save: 'wedocs-form-save',
    confirm: 'wedocs-confirm',
    confirmYes: 'wedocs-confirm-yes',
    panelClose: 'wedocs-panel-close',
  },

  docs: {
    newDoc: 'wedocs-docs-new',
  },

  settings: {
    panel: (id: string) => `wedocs-nav-${id}`,
    shortcode: /^wedocs-shortcode-wedocs(_[a-z]+)?$/,
    attribute: (tag: string) => new RegExp(`^wedocs-shortcode-${tag}-`),
    copy: (tag: string) => `wedocs-shortcode-copy-${tag}`,
  },

  faq: {
    newGroup: 'wedocs-faq-new',
    groupMenu: /^wedocs-faq-group-menu-/,
    addQuestion: /^wedocs-faq-add-/,
    // One per rich text editor; the class is the editor's own.
    editor: '.ProseMirror',
    toast: '[data-sonner-toast]',
  },

  // The site frontend. A part is found by its root element; the rest are test
  // ids for getByTestId(). An id that repeats ends with the IDs of its record.
  frontend: {
    docsPart: '[data-wedocs-part="docs-home"]',
    docsList: 'wedocs-home-list',
    docCard: /^wedocs-home-doc-\d+$/,
    docTitle: /^wedocs-home-doc-link-\d+$/,
    docMoreLink: /^wedocs-home-more-\d+$/,
    docSection: /^wedocs-home-section-\d+$/,
    pagination: 'wedocs-home-pagination',
    paginationInfo: 'wedocs-home-pagination-info',
    paginationNext: 'wedocs-home-pagination-next',
    paginationPrev: 'wedocs-home-pagination-prev',

    faqPart: '[data-wedocs-part="faq"]',
    faqGroup: /^wedocs-faq-group-\d+$/,
    faqItem: /^wedocs-faq-item-\d+-\d+$/,
    faqQuestion: /^wedocs-faq-question-\d+-\d+$/,
    faqAnswer: /^wedocs-faq-answer-\d+-\d+$/,
  },
};
