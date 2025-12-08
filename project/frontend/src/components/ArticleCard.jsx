import { useState } from 'react';
import CommentList from './CommentList';

function ArticleCard({ article, onDelete }) {
  const [showComments, setShowComments] = useState(false);

  // format date in French, Europe/Paris timezone
  const formatDate = (dateString) => {
    if (!dateString) return 'N/A';
    try {
      const dt = new Date(dateString);
      return new Intl.DateTimeFormat('fr-FR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
        timeZone: 'Europe/Paris',
      }).format(dt);
    } catch {
      return dateString;
    }
  };

  return (
    <div className="card">
      <h3>{article.title}</h3>

      <div style={{ color: '#7f8c8d', fontSize: '0.9em', marginBottom: '0.5rem' }}>
        Par {article.author} • {formatDate(article.created_at)}
      </div>

      {article.image && (
        // use picture for webp + fallback and lazy loading
        <picture>
          {article.image.large_webp && (
            <source
              type="image/webp"
              srcSet={`${article.image.large_webp} 1200w, ${article.image.medium_webp} 800w, ${article.image.thumb_webp} 300w`}
            />
          )}
          <img
            src={article.image.large || article.image.medium || article.image.thumb}
            srcSet={`${article.image.large || ''} 1200w, ${article.image.medium || ''} 800w, ${article.image.thumb || ''} 300w`}
            sizes="(max-width: 600px) 300px, (max-width: 1200px) 800px, 1200px"
            alt={article.title}
            loading="lazy"
            style={{ width: '100%', height: 'auto', display: 'block', marginBottom: '0.75rem' }}
            width="600"
            height="400"
          />
        </picture>
      )}

      <p style={{ marginBottom: '1rem', whiteSpace: 'pre-wrap' }}>{article.content}</p>

      <div style={{ display: 'flex', gap: '0.5rem', alignItems: 'center' }}>
        <button
          onClick={() => setShowComments(!showComments)}
          style={{ fontSize: '0.9em' }}
        >
          {showComments ? 'Masquer' : 'Afficher'} commentaires ({article.comments_count || 0})
        </button>

        {onDelete && (
          <button
            onClick={() => onDelete(article.id)}
            style={{
              backgroundColor: '#e74c3c',
              color: '#fff',
              border: 'none',
              padding: '0.4rem 0.6rem',
              cursor: 'pointer',
              fontSize: '0.9em',
            }}
          >
            Supprimer
          </button>
        )}
      </div>

      {showComments && (
        <div style={{ marginTop: '1rem', borderTop: '1px solid #ecf0f1', paddingTop: '1rem' }}>
          <CommentList articleId={article.id} />
        </div>
      )}
    </div>
  );
}

export default ArticleCard;