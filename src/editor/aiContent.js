/** What the AI wrote: whether it can be used, and as the blocks of the editor. */

import { __ } from '@wordpress/i18n';
import { createBlock } from '@wordpress/blocks';
import { elementsOf } from './aiText';

// Validate AI-generated content
export const validateGeneratedContent = (content) => {
    const errors = [];

    if (content === null) {
        errors.push(__('Generated content contains potentially unsafe HTML elements.', 'wedocs'));
        return { isValid: false, errors };
    }

    // Check if content is empty
    if (content.length === 0) {
        errors.push(__('Generated content is empty.', 'wedocs'));
        return { isValid: false, errors };
    }

    // Check for basic HTML structure
    const hasParagraphs = /<p[^>]*>.*?<\/p>/i.test(content);
    const hasHeadings = /<h[1-6][^>]*>.*?<\/h[1-6]>/i.test(content);

    if (!hasParagraphs && !hasHeadings) {
        errors.push(__('Generated content should contain at least paragraphs or headings.', 'wedocs'));
    }

    // Check for minimum content length
    const textContent = content.replace(/<[^>]*>/g, '').trim();
    if (textContent.length < 50) {
        errors.push(__('Generated content is too short. Please try again with more specific keywords.', 'wedocs'));
    }

    // Check for maximum content length (prevent extremely long content)
    if (textContent.length > 10000) {
        errors.push(__('Generated content is too long. Please try again with more focused keywords.', 'wedocs'));
    }

    return {
        isValid: errors.length === 0,
        errors
    };
};

// Parse HTML content and create appropriate blocks
export const createContentBlocks = (htmlContent) => {
    const blocks = [];

    // Process each top-level element
    elementsOf(htmlContent).forEach(element => {
        const tagName = element.tagName.toLowerCase();
        
        switch (tagName) {
            case 'h1':
            case 'h2':
            case 'h3':
            case 'h4':
            case 'h5':
            case 'h6':
                const level = parseInt(tagName.charAt(1));
                blocks.push(createBlock('core/heading', {
                    content: element.innerHTML,
                    level: level
                }));
                break;
                
            case 'p':
                blocks.push(createBlock('core/paragraph', {
                    content: element.innerHTML
                }));
                break;
                
            case 'ul':
            case 'ol':
                const listType = tagName === 'ul' ? 'ul' : 'ol';
                const listItems = Array.from(element.querySelectorAll('li')).map(li => li.innerHTML);
                blocks.push(createBlock('core/list', {
                    values: listItems,
                    ordered: listType === 'ol'
                }));
                break;
                
            case 'blockquote':
                blocks.push(createBlock('core/quote', {
                    value: element.innerHTML
                }));
                break;
                
            default:
                // For any other HTML content, use HTML block
                blocks.push(createBlock('core/html', {
                    content: element.outerHTML
                }));
                break;
        }
    });
    
    // If no blocks were created (e.g., only text), create a paragraph
    if (blocks.length === 0) {
        blocks.push(createBlock('core/paragraph', {
            content: htmlContent
        }));
    }
    
    return blocks;
};
