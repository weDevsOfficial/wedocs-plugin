import { __ } from '@wordpress/i18n';
import { useState, useEffect, useMemo } from '@wordpress/element';
import {
    Modal,
    Button,
    TextControl,
    TextareaControl,
    ToggleControl,
    Notice,
    Spinner,
    PanelBody,
    PanelRow,
    Card,
    CardBody,
    CardHeader,
    Flex,
    FlexItem,
    __experimentalHStack as HStack,
    __experimentalVStack as VStack,
} from '@wordpress/components';
import { useSelect, useDispatch } from '@wordpress/data';
import { store as editorStore } from '@wordpress/editor';
import { store as blockEditorStore } from '@wordpress/block-editor';
import AiDocWriterPreview from './AiDocWriterPreview';
import aiService from './aiService';
import { createContentBlocks, validateGeneratedContent } from './aiContent';
import { existingContentText, generateDynamicPrompt, systemPromptText } from './aiPrompts';
import { cleanAiText } from './aiText';

const AiDocWriterModal = ({ isOpen, onClose }) => {
    const [title, setTitle] = useState('');
    const [prompt, setPrompt] = useState('');
    const [keywords, setKeywords] = useState('');
    const [overwriteContent, setOverwriteContent] = useState(false);
    const [useExistingContent, setUseExistingContent] = useState(true);
    const [isGenerating, setIsGenerating] = useState(false);
    const [generatedContent, setGeneratedContent] = useState('');
    const [showPreview, setShowPreview] = useState(false);
    const [error, setError] = useState('');
    const [isTruncated, setIsTruncated] = useState(false);
    const [images, setImages] = useState([]);

    // WordPress editor dispatch hooks
    const { insertBlocks, replaceBlocks, insertDefaultBlock } = useDispatch(blockEditorStore);
    const { editPost } = useDispatch(editorStore);

    // Get current post data and editor state with enhanced cursor detection
    const editorData = useSelect((select) => {
        const { getCurrentPost, getEditedPostContent } = select('core/editor');
        const { 
            getSelectedBlockClientId, 
            getBlocks, 
            getSelectedBlock,
            getBlockInsertionPoint,
            getBlockOrder
        } = select('core/block-editor');
        
        return {
            post: getCurrentPost(),
            content: getEditedPostContent(),
            selectedBlockClientId: getSelectedBlockClientId(),
            blocks: getBlocks(),
            selectedBlock: getSelectedBlock(),
            insertionPoint: getBlockInsertionPoint(),
            blockOrder: getBlockOrder()
        };
    }, []);

    // Create stable references using useMemo
    const { currentPost, selectedBlockId, blocks, cursorPosition } = useMemo(() => {
        const post = editorData.post;
        const content = editorData.content;
        const selectedBlockClientId = editorData.selectedBlockClientId;
        const blocks = editorData.blocks || [];
        const selectedBlock = editorData.selectedBlock;
        const insertionPoint = editorData.insertionPoint;
        const blockOrder = editorData.blockOrder || [];
        
        return {
            currentPost: {
                id: post?.id || null,
                title: post?.title || '',
                contentRaw: content || '',
                contentRendered: content || ''
            },
            selectedBlockId: selectedBlockClientId || null,
            blocks: blocks,
            cursorPosition: {
                selectedBlock: selectedBlock,
                insertionPoint: insertionPoint,
                blockOrder: blockOrder,
                hasSelection: !!selectedBlockClientId,
                selectedBlockIndex: selectedBlock ? blockOrder.indexOf(selectedBlock.clientId) : -1
            }
        };
    }, [editorData]);

    // Pre-fill title with current post title
    useEffect(() => {
        if (currentPost?.title && !title) {
            setTitle(currentPost.title);
        }
    }, [currentPost]);

    // Update prompt when title or keywords change
    useEffect(() => {
        const dynamicPrompt = generateDynamicPrompt(title, keywords);
        setPrompt(dynamicPrompt);
    }, [title, keywords]);

    const handleGenerate = async () => {
        if (!title.trim()) {
            setError(__('Please enter a documentation title.', 'wedocs'));
            return;
        }

        if (!keywords.trim()) {
            setError(__('Please enter keywords to guide the AI.', 'wedocs'));
            return;
        }

        setError('');
        setIsGenerating(true);

        try {
            // Get AI settings to determine provider and model
            const aiSettings = aiService.getAiSettings();

            // Check if AI is properly configured
            if (!aiSettings.providers[aiSettings.default_provider]?.has_api_key) {
                setError(__('AI service is not configured. Please set up your AI provider settings in weDocs > Settings > AI Control Settings.', 'wedocs'));
                return;
            }

            // Use AI service to generate content
            let systemPrompt = systemPromptText();

            // Add existing content context if enabled
            let enhancedPrompt = prompt;
            if (useExistingContent && currentPost?.contentRaw) {
                const existingContentContext = __(
                    'EXISTING DOCUMENT CONTEXT:\n{content}\n\nPlease generate new content that complements and builds upon the existing content above. Maintain consistency in tone, style, and structure. Avoid duplicating information already covered.',
                    'wedocs'
                ).replace('{content}', currentPost.contentRaw);
                
                enhancedPrompt = `${existingContentContext}\n\n${prompt}`;
                
                systemPrompt += ' ' + existingContentText();
            }

            const selectedModel = aiSettings.providers[aiSettings.default_provider].selected_model;

            // Prepare images for the API (only send the id).
            const imagePayload = images.map(img => ({
                id: img.id,
            }));

            const result = await aiService.generateContent(enhancedPrompt, {
                provider: aiSettings.default_provider,
                model: selectedModel,
                systemPrompt: systemPrompt,
                maxTokens: 2000,
                temperature: 0.7,
                images: imagePayload,
            });


                if (!result.content) {
                    throw new Error(__('AI service returned empty content', 'wedocs'));
                }

                // Clean the generated content
                const cleanedContent = cleanAiText(result.content);

            // Validate the generated content
            const validation = validateGeneratedContent(cleanedContent);

            if (!validation.isValid) {
                setError(validation.errors.join(' '));
                return;
            }

            setGeneratedContent(cleanedContent);
            setIsTruncated(!! result.truncated);
            setShowPreview(true);
        } catch (err) {
            setError(err.message || __('Failed to generate content. Please try again.', 'wedocs'));
        } finally {
            setIsGenerating(false);
        }
    };

    const handleAccept = () => {
        try {
            // Create blocks from the generated content
            const contentBlocks = createContentBlocks(generatedContent);

            if (overwriteContent) {
                // Overwrite Mode: Replace entire post content
                const blockIds = blocks.map(block => block.clientId).filter(id => id);
                
                if (blockIds.length > 0) {
                    replaceBlocks(blockIds, contentBlocks);
                } else {
                    insertBlocks(contentBlocks);
                }
            } else {
                // Insert Mode: Insert at current cursor position
                // Use reliable method that appends to end of document
                const currentBlocks = wp.data.select('core/block-editor').getBlocks();

                // replaceBlocks() with no client IDs does nothing, so on an
                // empty article the generated text was dropped. Insert it, and
                // take the place of a lone empty paragraph if that is all there is.
                const onlyEmptyParagraph = currentBlocks.length === 1
                    && currentBlocks[0].name === 'core/paragraph'
                    && ! String( currentBlocks[0].attributes?.content ?? '' ).trim();

                if (currentBlocks.length === 0) {
                    wp.data.dispatch('core/block-editor').insertBlocks(contentBlocks);
                } else if (onlyEmptyParagraph) {
                    wp.data.dispatch('core/block-editor').replaceBlocks(currentBlocks[0].clientId, contentBlocks);
                } else {
                    const allBlocks = [...currentBlocks, ...contentBlocks];
                    const allBlockIds = currentBlocks.map(block => block.clientId);
                    wp.data.dispatch('core/block-editor').replaceBlocks(allBlockIds, allBlocks);
                }
            }
            
            // Close modal
            onClose();
            
        } catch (error) {
            setError(__('Failed to insert content. Please try again.', 'wedocs'));
        }
    };

    const handleReject = () => {
        setShowPreview(false);
        setGeneratedContent('');
    };

    const handleClose = () => {
        setShowPreview(false);
        setGeneratedContent('');
        setError('');
        setImages([]);
        onClose();
    };

    return (
        <Modal
            title={__('weDocs AI Doc Writer', 'wedocs')}
            onRequestClose={handleClose}
            className="wedocs-ai-doc-writer-modal"
            size="large"
        >
            {!showPreview ? (
                <VStack spacing={4}>
                    <Card>
                        <CardBody>
                            <VStack spacing={3}>
                                <TextControl
                                    label={__('Documentation Title', 'wedocs')}
                                    value={title}
                                    onChange={setTitle}
                                    placeholder={__('Enter your documentation title here...', 'wedocs')}
                                    help={__('The title will be used to generate relevant content.', 'wedocs')}
                                    __nextHasNoMarginBottom
                                    __next40pxDefaultSize
                                />

                                <TextControl
                                    label={__('Keywords', 'wedocs')}
                                    value={keywords}
                                    onChange={setKeywords}
                                    placeholder={__('Add keywords to guide AI (comma-separated)...', 'wedocs')}
                                    help={__('Enter relevant keywords separated by commas.', 'wedocs')}
                                    __nextHasNoMarginBottom
                                    __next40pxDefaultSize
                                />

                                <TextareaControl
                                    label={__('AI Instructions', 'wedocs')}
                                    value={prompt}
                                    onChange={setPrompt}
                                    rows={4}
                                    placeholder={__('AI instructions will be auto-generated from title and keywords...', 'wedocs')}
                                    help={__('Instructions are automatically generated from your title and keywords. You can edit them manually if needed.', 'wedocs')}
                                    __nextHasNoMarginBottom
                                />

                                {/**
                                 * Filter: wedocs_ai_doc_writer_modal_fields
                                 *
                                 * Allows Pro and other extensions to add fields to the AI Doc Writer modal.
                                 * Used for adding image upload functionality in Pro version.
                                 *
                                 * @since 2.2.0
                                 *
                                 * @param {null}     content      Default content (null).
                                 * @param {Object}   modalState   Current modal state including title, keywords, prompt, images.
                                 * @param {Object}   stateSetters Object containing state setter functions.
                                 * @param {Object}   aiSettings   AI settings from weDocsEditorVars.
                                 */}
                                {wp.hooks.applyFilters(
                                    'wedocs_ai_doc_writer_modal_fields',
                                    null,
                                    { title, keywords, prompt, images },
                                    { setImages },
                                    window.weDocsEditorVars?.aiSettings || {}
                                )}

                                <ToggleControl
                                    label={__('Use existing post content', 'wedocs')}
                                    checked={useExistingContent}
                                    onChange={setUseExistingContent}
                                    help={__('When enabled, the AI will consider your existing post content to maintain consistency and avoid duplication.', 'wedocs')}
                                    __nextHasNoMarginBottom
                                />

                                <ToggleControl
                                    label={__('Overwrite your existing Doc', 'wedocs')}
                                    checked={overwriteContent}
                                    onChange={setOverwriteContent}
                                    help={__('When enabled, AI content will replace the entire document. When disabled, content will be inserted at the end of the current contents.', 'wedocs')}
                                    __nextHasNoMarginBottom
                                />
                            </VStack>
                        </CardBody>
                    </Card>

                    {error && (
                        <Notice status="error" isDismissible={false}>
                            {error}
                        </Notice>
                    )}

                    <HStack justify="flex-end" spacing={2}>
                        <Button variant="secondary" onClick={handleClose}>
                            {__('Cancel', 'wedocs')}
                        </Button>
                        <Button
                            variant="primary"
                            onClick={handleGenerate}
                            disabled={isGenerating}
                        >
                            {isGenerating ? (
                                <>
                                    <Spinner />
                                    {__('Generating...', 'wedocs')}
                                </>
                            ) : (
                                __('Generate Content', 'wedocs')
                            )}
                        </Button>
                    </HStack>
                </VStack>
            ) : (
                <AiDocWriterPreview
                    content={generatedContent}
                    truncated={isTruncated}
                    onAccept={handleAccept}
                    onReject={handleReject}
                    onClose={handleClose}
                />
            )}
        </Modal>
    );
};

export default AiDocWriterModal;
