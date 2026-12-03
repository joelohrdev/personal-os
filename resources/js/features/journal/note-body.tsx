/**
 * Shows Markdown the server has already rendered. The server escapes raw HTML and
 * drops unsafe links, so this is the only place notes are injected as HTML.
 */
export function NoteBody({ html }: { html: string }) {
    if (html === '') {
        return null;
    }

    return (
        <div className="rich-text" dangerouslySetInnerHTML={{ __html: html }} />
    );
}
