/**
 * AI Service Utility
 *
 * Centralized service for managing AI provider integrations
 * and API calls across all AI-powered features in weDocs.
 *
 * Available WordPress Filters:
 *
 * @filter wedocs_ai_service_providers
 * Allows customization of AI service provider configurations including models,
 * base URLs, and provider names for the AI service utility.
 *
 * @since 2.0.0
 */

import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';

class AiService {
    constructor() {
        // Use centralized provider configs from WordPress
        this.providers = window.weDocsEditorVars?.aiProviderConfigs || {};

        /**
         * Filter: wedocs_ai_service_providers
         *
         * Allows customization of AI service provider configurations including models,
         * base URLs, and provider names for the AI service utility.
         *
         * @param {Object} providers - The providers configuration object
         * @param {Object} providers.openai - OpenAI provider configuration
         * @param {string} providers.openai.name - Provider display name
         * @param {string} providers.openai.baseUrl - API base URL
         * @param {Object} providers.openai.models - Available models object (key: model_id, value: display_name)
         * @param {Object} providers.anthropic - Anthropic provider configuration
         * @param {Object} providers.google - Google Gemini provider configuration
         *
         * @example
         * // Add a new model to OpenAI
         * wp.hooks.addFilter('wedocs_ai_service_providers', 'my-plugin', function(providers) {
         *     providers.openai.models['gpt-4-turbo'] = 'GPT-4 Turbo';
         *     return providers;
         * });
         *
         * @example
         * // Add a completely new provider
         * wp.hooks.addFilter('wedocs_ai_service_providers', 'my-plugin', function(providers) {
         *     providers.custom_provider = {
         *         name: 'Custom AI Provider',
         *         baseUrl: 'https://api.custom-provider.com/v1',
         *         models: {
         *             'custom-model-1': 'Custom Model 1',
         *             'custom-model-2': 'Custom Model 2'
         *         }
         *     };
         *     return providers;
         * });
         *
         * @example
         * // Modify existing provider configuration
         * wp.hooks.addFilter('wedocs_ai_service_providers', 'my-plugin', function(providers) {
         *     providers.openai.baseUrl = 'https://custom-openai-proxy.com/v1';
         *     return providers;
         * });
         *
         * @since 2.0.0
         */
        this.providers = wp.hooks.applyFilters('wedocs_ai_service_providers', this.providers);
    }

    /**
     * Get the AI settings the page came with. Each provider says with
     * `has_api_key` whether it has a key; the key itself stays on the server.
     */
    getAiSettings() {
        const settings = window.weDocsEditorVars?.aiSettings;

        return settings?.providers ? settings : this.getDefaultAiSettings();
    }

    /**
     * Get default AI settings structure
     */
    getDefaultAiSettings() {
        const providers = {};

        // Generate settings from centralized configs
        Object.keys(this.providers).forEach(providerKey => {
            const provider = this.providers[providerKey];
            const modelKeys = Object.keys(provider.models);
            const firstModel = modelKeys[0]; // Use first model as default

            providers[providerKey] = {
                has_api_key: false,
                models: modelKeys,
                selected_model: firstModel
            };

        });

        return {
            default_provider: 'openai',
            providers: providers
        };
    }

    /**
     * Generate content using AI.
     *
     * @since 2.0.0
     * @since 2.2.0 Added support for images parameter for vision analysis.
     *
     * @param {string} prompt  The prompt to send to the AI.
     * @param {Object} options Generation options.
     * @param {string} options.provider     AI provider (openai, anthropic, google).
     * @param {string} options.model        Model to use.
     * @param {number} options.maxTokens    Maximum tokens to generate.
     * @param {number} options.temperature  Temperature for generation.
     * @param {string} options.systemPrompt System prompt for the AI.
     * @param {Array}  options.images       Array of image objects for vision analysis.
     *
     * @return {Promise<Object>} Generated content and usage stats.
     */
    async generateContent(prompt, options = {}) {
        try {
            const aiSettings = this.getAiSettings();
            const {
                provider = aiSettings.default_provider,
                model = null,
                images = [],
            } = options;

            // Get provider and model configuration.
            const providerConfig = aiSettings.providers[provider];

            if (!providerConfig) {
                throw new Error(__('AI provider not configured', 'wedocs'));
            }

            const selectedModel = model || providerConfig.selected_model;

            // Make the API call directly via WordPress REST API
            // Pass prompt and options directly instead of creating provider-specific payloads
            const requestBody = {
                prompt: prompt,
                provider: provider,
                model: selectedModel || '',
                max_tokens: options.maxTokens || 2000,
                temperature: options.temperature || 0.7,
                system_prompt: options.systemPrompt || __('You are a helpful documentation assistant.', 'wedocs'),
                images: images.map((image) => image.id),
            };

            try {
                const data = await apiFetch({
                    path: '/wedocs/v1/ai/generate',
                    method: 'POST',
                    data: requestBody
                });

                // Return in format expected by callers
                return {
                    content: data.content || '',
                    usage: data.usage || null,
                    truncated: !! data.truncated
                };
            } catch (error) {
                // apiFetch rejects with the REST error body ({ code, message, data }),
                // so show the provider's own message, such as a retired model.
                let errorMessage = error?.message || error?.code || __('AI content generation failed. Please try again.', 'wedocs');

                // Clean up HTML error messages (WordPress fatal errors)
                if (errorMessage.includes('<p>') || errorMessage.includes('critical error')) {
                    errorMessage = __('A server error occurred. Please try again or contact support if the problem persists.', 'wedocs');
                }

                throw new Error(errorMessage);
            }
        } catch (error) {
            throw error;
        }
    }
}

// Create and export a singleton instance
const aiService = new AiService();
export default aiService;
