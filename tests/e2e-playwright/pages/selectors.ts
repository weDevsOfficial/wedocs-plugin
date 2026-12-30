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
    cancel: 'wedocs-form-cancel',
    confirm: 'wedocs-confirm',
    confirmYes: 'wedocs-confirm-yes',
    confirmNo: 'wedocs-confirm-no',
    panelClose: 'wedocs-panel-close',
    // The screen could not be shown, or may not be.
    problem: 'wedocs-problem',
    columnOf: (id: number) => `wedocs-column-${id}`,
    cardMenuOf: (id: number) => `wedocs-card-menu-${id}`,
    pager: 'wedocs-pager',
    pagerPage: (page: number) => `wedocs-pager-${page}`,
    pagerNext: 'wedocs-pager-next',
    draft: 'wedocs-form-draft',
    // An entry of the WordPress menu that opens a screen of the app.
    wordPressMenu: (screen: string) => `#adminmenu .wp-submenu a[href$="page=wedocs#/${screen}"]`,
  },

  docs: {
    newDoc: 'wedocs-docs-new',
    docMenu: (id: number) => `wedocs-doc-menu-${id}`,
    changeIcon: 'wedocs-action-icon',
    iconSearch: 'wedocs-form-search',
    icon: (name: string) => `wedocs-icon-${name}`,
    removeIcon: 'wedocs-form-remove',
    trash: 'wedocs-docs-trash',
    // The page of one doc.
    openDoc: (id: number) => `wedocs-doc-open-${id}`,
    dragDoc: (id: number) => `wedocs-doc-drag-${id}`,
    openSection: (id: number) => `wedocs-section-open-${id}`,
    article: (id: number) => `wedocs-docs-article-${id}`,
    dragArticle: (id: number) => `wedocs-docs-article-drag-${id}`,
    foldArticle: (id: number) => `wedocs-docs-fold-${id}`,
    back: 'wedocs-docs-back',
  },

  trash: {
    back: 'wedocs-trash-back',
    emptyTrash: 'wedocs-trash-empty',
    row: (id: number) => `wedocs-trash-row-${id}`,
    restore: (id: number) => `wedocs-trash-restore-${id}`,
    remove: (id: number) => `wedocs-trash-delete-${id}`,
  },

  settings: {
    panel: (id: string) => `wedocs-nav-${id}`,
    shortcode: /^wedocs-shortcode-wedocs(_[a-z]+)?$/,
    attribute: (tag: string) => new RegExp(`^wedocs-shortcode-${tag}-`),
    copy: (tag: string) => `wedocs-shortcode-copy-${tag}`,
    field: (key: string) => `wedocs-setting-${key}`,
    choice: (key: string, value: string) => `wedocs-setting-${key}-${value}`,
    locked: (key: string) => `wedocs-setting-${key}-locked`,
    lockedChoice: (key: string, value: string) => `wedocs-setting-${key}-${value}-locked`,
    preview: 'wedocs-template-preview',
    // What a locked panel of Pro shows of itself.
    sample: 'wedocs-pro-sample',
    // On the card of an AI provider: whether it has a key.
    keyStatus: (provider: string) => `wedocs-setting-ai.default_provider-${provider}-status`,
    save: 'wedocs-settings-save',
    discard: 'wedocs-settings-discard',
  },

  faq: {
    newGroup: 'wedocs-faq-new',
    groupMenu: /^wedocs-faq-group-menu-/,
    // On the row of a group.
    rowOpen: /^wedocs-faq-open-/,
    rowEdit: /^wedocs-faq-edit-/,
    rowDelete: /^wedocs-faq-delete-/,
    rowActive: /^wedocs-faq-active-/,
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

    helpDeskPart: '[data-wedocs-part="docs-home-help-desk"]',
    directoryPart: '[data-wedocs-part="docs-home-directory"]',
    letters: 'wedocs-home-letters',
    tilesPart: '[data-wedocs-part="docs-home-tiles"]',
    section: (id: number) => `wedocs-home-section-${id}`,
    band: 'wedocs-home-band',
    trending: 'wedocs-home-trending',
    docOf: (id: number) => `wedocs-home-doc-${id}`,

    // The search dialog of the docs home.
    homeSearchField: 'wedocs-home-search-field',
    homeSearchSubmit: 'wedocs-home-search-submit',
    search: 'wedocs-search',
    searchField: 'wedocs-search-field',
    searchStatus: 'wedocs-search-status',
    searchResult: /^wedocs-search-result-/,
  },

  // The page of a doc, as the classic template draws it.
  docPage: {
    article: 'wedocs-doc-article',
    listHandle: 'wedocs-doc-resize',
    content: 'wedocs-doc-content',
    // The link anchor.js puts beside a heading.
    headingLink: '.anchorjs-link',
    navPrev: 'wedocs-doc-nav-prev',
    print: 'wedocs-doc-print',
    navNext: 'wedocs-doc-nav-next',

    menu: 'wedocs-doc-menu',
    menuList: 'wedocs-doc-menu-list',
    menuOpen: 'wedocs-doc-menu-open',
    menuClose: 'wedocs-doc-menu-close',

    picker: 'wedocs-doc-picker',
    pickerToggle: 'wedocs-doc-picker-toggle',

    // The search dialog of this page is of the blocks' script and has no test ids.
    search: 'wedocs-doc-search-field',
    searchSubmit: 'wedocs-doc-search-submit',
    searchDialog: '#wedocs-single-doc-search-modal',
    searchField: '#doc-search-input',
    searchResult: '#wedocs-single-doc-search-modal .doc-search-hit-result',
    searchEmpty: '#wedocs-single-doc-search-modal .doc-empty-search',

    vote: 'wedocs-vote',
    voteFor: (type: 'positive' | 'negative') => `wedocs-vote-${type}`,
    voteCount: '.count',
    // The answer to a vote takes the place of the question.
    voteAnswer: '.feedback-content .wedocs-alert',

    help: 'wedocs-doc-help',
    contact: 'wedocs-contact',
    contactForm: 'wedocs-contact-form',
    contactField: (name: string) => `wedocs-contact-${name}`,
    contactErrors: 'wedocs-contact-errors',
    contactSubmit: 'wedocs-contact-submit',
  },
};
