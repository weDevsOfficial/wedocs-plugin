import { __ } from '@wordpress/i18n';

/**
 * Whether the default AI provider has a key, as far as this page knows.
 *
 * The editor of a template comes without the settings: there the server decides.
 */
export const isAiReady = () => {
    const vars = window.weDocsEditorVars;

    if (!vars) {
        return true;
    }

    const { default_provider: provider = 'openai', providers = {} } = vars.aiSettings ?? {};

    return Boolean(providers[provider]?.has_api_key);
};

export const aiNotReadyText = () =>
    __('AI service is not configured. Please set up your AI provider settings in weDocs > Settings > AI Control Settings.', 'wedocs');
