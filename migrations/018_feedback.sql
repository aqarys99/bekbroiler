-- ТЗ разд. 8: обращения с формы обратной связи на сайте.
CREATE TABLE feedback (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT NOT NULL,
    phone       TEXT NOT NULL,
    message     TEXT NOT NULL,
    lang        TEXT NOT NULL DEFAULT 'ru',
    status      TEXT NOT NULL DEFAULT 'new',  -- new | done
    ip          TEXT NOT NULL DEFAULT '',
    mail_sent   INTEGER NOT NULL DEFAULT 0,
    created_at  TEXT NOT NULL,
    handled_at  TEXT NULL,
    handled_by  INTEGER NULL
);
CREATE INDEX idx_feedback_status ON feedback (status, created_at);
