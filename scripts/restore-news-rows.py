"""One-off: add the three older news stories (previously hard-coded on news.html) to the live SQLite DB."""
import sqlite3
import datetime
import re

db = sqlite3.connect("/data/afh.db")
cur = db.cursor()

stories = [
    ("Media", "World AIDS Day seminar", "A 92HD News media package recorded the hospital's awareness session on HIV testing and stigma.", "cpr"),
    ("Public health", "Dengue awareness drive", "Seasonal campaign on vector control and warning signs, produced by the hospital's own team.", "er"),
    ("Academics", "Nursing competencies workshop", "Green International University's School of Nursing held its research workshop with AFH's nursing leadership.", "peds"),
]

now = datetime.datetime.utcnow().strftime("%Y-%m-%d %H:%M:%S")
for i, (tag, title, body, slug_img) in enumerate(stories):
    slug = re.sub(r"[^a-z0-9]+", "-", title.lower()).strip("-")
    if cur.execute("select id from news_items where slug=?", (slug,)).fetchone():
        print("exists:", slug)
        continue
    media = cur.execute("select id from media where slug=?", (slug_img,)).fetchone()
    if not media:
        media = cur.execute("select id from media where slug='hospital'").fetchone()
    day = (datetime.date.today() - datetime.timedelta(days=3 + i)).isoformat()
    cur.execute(
        "insert into news_items (tag, title, body, slug, media_id, published, published_on, created_at, updated_at) values (?,?,?,?,?,1,?,?,?)",
        (tag, title, body, slug, media[0] if media else None, day, now, now),
    )
    print("added:", slug)
db.commit()
print("total news:", cur.execute("select count(*) from news_items").fetchone()[0])
