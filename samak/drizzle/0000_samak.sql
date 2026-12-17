CREATE TABLE users (id TEXT PRIMARY KEY, email TEXT UNIQUE NOT NULL, name TEXT NOT NULL, password TEXT, role TEXT NOT NULL DEFAULT 'buyer' CHECK(role IN ('buyer','seller','admin','moderator')), shop TEXT, verified INTEGER NOT NULL DEFAULT 0, created INTEGER NOT NULL);
--> statement-breakpoint
CREATE TABLE sessions (id TEXT PRIMARY KEY, user_id TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE, expires INTEGER NOT NULL);
--> statement-breakpoint
CREATE TABLE products (id TEXT PRIMARY KEY, seller_id TEXT NOT NULL REFERENCES users(id), title TEXT NOT NULL, description TEXT NOT NULL, category TEXT NOT NULL, brand TEXT NOT NULL, condition TEXT NOT NULL, location TEXT NOT NULL, price INTEGER NOT NULL CHECK(price>=0), original_price INTEGER, image TEXT NOT NULL, images TEXT NOT NULL DEFAULT '[]', stock INTEGER NOT NULL DEFAULT 1 CHECK(stock>=0), shipping INTEGER NOT NULL DEFAULT 490, type TEXT NOT NULL DEFAULT 'fixed' CHECK(type IN ('fixed','auction','offer')), ends INTEGER, increment INTEGER NOT NULL DEFAULT 500, reserve INTEGER NOT NULL DEFAULT 0, start_price INTEGER NOT NULL DEFAULT 0, winner TEXT REFERENCES users(id), status TEXT NOT NULL DEFAULT 'active', created INTEGER NOT NULL);
--> statement-breakpoint
CREATE TABLE favorites (user_id TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE, product_id TEXT NOT NULL REFERENCES products(id), PRIMARY KEY(user_id,product_id));
--> statement-breakpoint
CREATE TABLE cart (user_id TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE, product_id TEXT NOT NULL REFERENCES products(id), quantity INTEGER NOT NULL CHECK(quantity BETWEEN 1 AND 20), PRIMARY KEY(user_id,product_id));
--> statement-breakpoint
CREATE TABLE orders (id TEXT PRIMARY KEY, user_id TEXT NOT NULL REFERENCES users(id), request_key TEXT NOT NULL, total INTEGER NOT NULL, discount INTEGER NOT NULL DEFAULT 0, address TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'paid_demo', created INTEGER NOT NULL, UNIQUE(user_id,request_key));
--> statement-breakpoint
CREATE TABLE shipments (id TEXT PRIMARY KEY, order_id TEXT NOT NULL REFERENCES orders(id), seller_id TEXT NOT NULL REFERENCES users(id), shipping INTEGER NOT NULL, status TEXT NOT NULL DEFAULT 'preparing', tracking TEXT, UNIQUE(order_id,seller_id));
--> statement-breakpoint
CREATE TABLE order_items (id TEXT PRIMARY KEY, order_id TEXT NOT NULL REFERENCES orders(id), product_id TEXT NOT NULL REFERENCES products(id), seller_id TEXT NOT NULL REFERENCES users(id), quantity INTEGER NOT NULL CHECK(quantity>0), price INTEGER NOT NULL, title TEXT NOT NULL, refunded INTEGER NOT NULL DEFAULT 0);
--> statement-breakpoint
CREATE TRIGGER order_stock_guard BEFORE INSERT ON order_items BEGIN SELECT CASE WHEN (SELECT stock FROM products WHERE id=NEW.product_id)<NEW.quantity OR (SELECT status FROM products WHERE id=NEW.product_id)!='active' THEN RAISE(ABORT,'Stock indisponible') END; END;
--> statement-breakpoint
CREATE TRIGGER order_stock_decrement AFTER INSERT ON order_items BEGIN UPDATE products SET stock=stock-NEW.quantity WHERE id=NEW.product_id; END;
--> statement-breakpoint
CREATE TRIGGER refund_stock AFTER UPDATE OF refunded ON order_items WHEN OLD.refunded=0 AND NEW.refunded=1 BEGIN UPDATE products SET stock=stock+NEW.quantity WHERE id=NEW.product_id; END;
--> statement-breakpoint
CREATE TABLE bids (id TEXT PRIMARY KEY, product_id TEXT NOT NULL REFERENCES products(id), user_id TEXT NOT NULL REFERENCES users(id), maximum INTEGER NOT NULL, created INTEGER NOT NULL);
--> statement-breakpoint
CREATE INDEX bids_product ON bids(product_id,maximum DESC,created);
--> statement-breakpoint
CREATE TRIGGER bid_guard BEFORE INSERT ON bids BEGIN SELECT CASE WHEN NOT EXISTS(SELECT 1 FROM products WHERE id=NEW.product_id AND type='auction' AND status='active' AND stock>0 AND ends>CAST(strftime('%s','now') AS INTEGER)*1000 AND seller_id!=NEW.user_id AND NEW.maximum>=price+increment) THEN RAISE(ABORT,'Enchère clôturée ou montant insuffisant') END; END;
--> statement-breakpoint
CREATE TRIGGER bid_price AFTER INSERT ON bids BEGIN UPDATE products SET winner=(SELECT user_id FROM bids WHERE product_id=NEW.product_id ORDER BY maximum DESC,created ASC,id ASC LIMIT 1), price=MIN((SELECT MAX(maximum) FROM bids WHERE product_id=NEW.product_id), MAX(price, start_price+increment, COALESCE((SELECT m FROM (SELECT MAX(maximum) AS m FROM bids WHERE product_id=NEW.product_id GROUP BY user_id ORDER BY m DESC LIMIT 1 OFFSET 1)),start_price)+increment)) WHERE id=NEW.product_id; END;
--> statement-breakpoint
CREATE TABLE offers (id TEXT PRIMARY KEY, product_id TEXT NOT NULL REFERENCES products(id), user_id TEXT NOT NULL REFERENCES users(id), amount INTEGER NOT NULL CHECK(amount>0), status TEXT NOT NULL DEFAULT 'pending', expires INTEGER NOT NULL, created INTEGER NOT NULL, last_by TEXT NOT NULL);
--> statement-breakpoint
CREATE TABLE messages (id TEXT PRIMARY KEY, sender TEXT NOT NULL REFERENCES users(id), recipient TEXT NOT NULL REFERENCES users(id), product_id TEXT REFERENCES products(id), body TEXT NOT NULL, created INTEGER NOT NULL);
--> statement-breakpoint
CREATE TABLE notifications (id TEXT PRIMARY KEY, user_id TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE, body TEXT NOT NULL, seen INTEGER NOT NULL DEFAULT 0, created INTEGER NOT NULL);
--> statement-breakpoint
CREATE TABLE tickets (id TEXT PRIMARY KEY, user_id TEXT NOT NULL REFERENCES users(id), order_id TEXT REFERENCES orders(id), product_id TEXT REFERENCES products(id), kind TEXT NOT NULL, body TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'open', created INTEGER NOT NULL);
--> statement-breakpoint
CREATE TABLE reviews (id TEXT PRIMARY KEY, product_id TEXT NOT NULL REFERENCES products(id), user_id TEXT NOT NULL REFERENCES users(id), rating INTEGER NOT NULL CHECK(rating BETWEEN 1 AND 5), body TEXT NOT NULL, created INTEGER NOT NULL, UNIQUE(user_id,product_id));
--> statement-breakpoint
CREATE TABLE saved_searches (id TEXT PRIMARY KEY, user_id TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE, query TEXT NOT NULL, created INTEGER NOT NULL);
--> statement-breakpoint
CREATE TABLE addresses (id TEXT PRIMARY KEY, user_id TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE, body TEXT NOT NULL);
--> statement-breakpoint
CREATE TABLE audit (id TEXT PRIMARY KEY, user_id TEXT NOT NULL, action TEXT NOT NULL, target TEXT NOT NULL, created INTEGER NOT NULL);
--> statement-breakpoint
CREATE TABLE newsletter (email TEXT PRIMARY KEY, created INTEGER NOT NULL);
--> statement-breakpoint
CREATE TABLE tokens (id TEXT PRIMARY KEY, user_id TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE, kind TEXT NOT NULL, expires INTEGER NOT NULL);
--> statement-breakpoint
CREATE TABLE rate_limits (id TEXT PRIMARY KEY, count INTEGER NOT NULL, expires INTEGER NOT NULL);
