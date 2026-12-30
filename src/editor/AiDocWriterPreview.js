import { __ } from '@wordpress/i18n';
import { Button, Notice, Card, CardBody, CardHeader, __experimentalHStack as HStack, __experimentalVStack as VStack } from '@wordpress/components';

// The text in a page of its own, in the look of the editor. The frame has no
// rights: no script runs in it, and it reaches nothing around it.
const pageOf = (content) => {
    const { dir, lang } = document.documentElement;

    return `<!DOCTYPE html><html dir="${dir}" lang="${lang}"><head><style>body{margin:0;padding:16px;background:#f9f9f9;color:#1e1e1e;font:13px/1.4 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif;overflow-wrap:anywhere}</style></head><body>${content}</body></html>`;
};

const AiDocWriterPreview = ({ content, truncated = false, onAccept, onReject, onClose }) => {
    return (
        <VStack spacing={4}>
            { truncated && (
                <Notice status="warning" isDismissible={false}>
                    {__(
                        'The AI reached its length limit, so this text stops before the end. Generate again or shorten the instructions.',
                        'wedocs'
                    )}
                </Notice>
            ) }
            <Card>
                <CardBody>
                    <iframe
                        sandbox=""
                        srcDoc={pageOf(content)}
                        title={__('Preview of the generated content', 'wedocs')}
                        data-testid="wedocs-ai-preview"
                        style={{
                            boxSizing: 'border-box',
                            width: '100%',
                            height: '400px',
                            border: '1px solid #ddd',
                            borderRadius: '4px'
                        }}
                    />
                </CardBody>
            </Card>

            <Notice status="info" isDismissible={false}>
                {__(
                    'The content above is formatted with HTML tags. When inserted, it will be properly formatted in your document.',
                    'wedocs'
                )}
            </Notice>

            <HStack justify="flex-end" spacing={2}>
                <Button
                    variant="secondary"
                    onClick={onClose}
                >
                    {__('Cancel', 'wedocs')}
                </Button>
                <Button
                    variant="secondary"
                    onClick={onReject}
                >
                    {__('Reject & Try Again', 'wedocs')}
                </Button>
                <Button
                    variant="primary"
                    onClick={onAccept}
                >
                    {__('Accept & Insert', 'wedocs')}
                </Button>
            </HStack>
        </VStack>
    );
};

export default AiDocWriterPreview;
