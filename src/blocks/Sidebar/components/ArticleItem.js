const ArticleItem = ({ article, attributes, level = 0 }) => {
    
    const {
        articleTitleTag,
        enableNestedArticles,
        docListStyles,
        treeStyles
    } = attributes;

    // Helper function to decode HTML entities
    const decodeHtmlEntities = (text) => {
        if (!text) return '';
        const textarea = document.createElement('textarea');
        textarea.innerHTML = text;
        return textarea.value;
    };

    // Helper function to get color value or fallback
    const getColorValue = (colorValue, fallback = '') => {
        return colorValue && colorValue.trim() !== '' ? colorValue : fallback;
    };

    const articleStyle = {
        // Only the first level is indented here; deeper levels are stepped by
        // the children wrapper, so indents do not stack (matches render.php).
        marginLeft: level === 1 ? `${parseInt(treeStyles?.indentation?.replace('px', '') || 20)}px` : '0',
        marginBottom: treeStyles?.itemSpacing || '4px',
        position: 'relative',
        backgroundColor: getColorValue(docListStyles.backgroundColor),
        padding: '8px 12px',
        borderLeft: level > 0 && treeStyles?.connectorColor ? `2px solid ${treeStyles.connectorColor}` : 'none',
        borderRadius: '4px'
    };

    const iconStyle = {
        color: getColorValue(docListStyles.textColor, '#6c757d'),
        fontSize: '14px',
        marginRight: '8px'
    };

    const textStyle = {
        color: getColorValue(docListStyles.textColor)
    };


    const TitleTag = articleTitleTag || 'h4';
    const children = article.children || [];
    const hasChildren = children.length > 0;

    return (
        <div className="wedocs-article transition-colors duration-200">
            {/* Visual connector line for nested items */}
            {level > 0 && (
                <div
                    className="wedocs-connector-line"
                    style={{
                        position: 'absolute',
                        left: `-${parseInt(treeStyles?.indentation?.replace('px', '') || 20) / 2}px`,
                        top: '0',
                        bottom: '0',
                        width: treeStyles?.connectorWidth || '1px',
                        backgroundColor: getColorValue(treeStyles?.connectorColor, '#e5e7eb')
                    }}
                />
            )}
            
            <div 
                className="flex items-center space-x-2"
                style={articleStyle}
            >
                <span 
                    className="wedocs-article-icon"
                    style={iconStyle}
                    aria-hidden="true"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth="1.5" stroke="currentColor" style={{ display: 'block', width: '16px', height: '16px' }}>
                        <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                </span>
                <TitleTag 
                    className={`wedocs-article-title ${TitleTag} m-0 flex-1`}
                    style={textStyle}
                >
                    <a 
                        href={article.permalink || `#${article.ID}`}
                        className="hover:underline transition-colors duration-200"
                        style={{ 
                            color: getColorValue(docListStyles.textColor),
                            textDecoration: 'none'
                        }}
                        onMouseEnter={(e) => {
                            const hoverColor = getColorValue(docListStyles.textColorHover);
                            if (hoverColor) {
                                e.target.style.color = hoverColor;
                            }
                        }}
                        onMouseLeave={(e) => {
                            const normalColor = getColorValue(docListStyles.textColor);
                            if (normalColor) {
                                e.target.style.color = normalColor;
                            }
                        }}
                    >
                        {decodeHtmlEntities(article.post_title)}
                    </a>
                </TitleTag>
                
            </div>
            
            {hasChildren && enableNestedArticles && (
                <div 
                    className="wedocs-article-children"
                    style={{
                        marginLeft: level > 0 ? `${parseInt(treeStyles?.indentation?.replace('px', '') || 20) / 2}px` : '0',
                        borderLeft: level > 0 && treeStyles?.connectorColor ? `${treeStyles?.connectorWidth || '1px'} solid ${treeStyles.connectorColor}` : 'none',
                        paddingLeft: level > 0 ? '8px' : '0'
                    }}
                >
                    {children.map((childArticle) => (
                        <ArticleItem
                            key={childArticle.ID}
                            article={childArticle}
                            attributes={attributes}
                            level={level + 1}
                        />
                    ))}
                </div>
            )}
            
            {/* When nested articles are disabled, show all child articles at the same level */}
            {hasChildren && !enableNestedArticles && (
                <>
                    {children.map((childArticle) => (
                        <ArticleItem
                            key={childArticle.ID}
                            article={childArticle}
                            attributes={attributes}
                            level={level}
                        />
                    ))}
                </>
            )}
        </div>
    );
};

export default ArticleItem;
