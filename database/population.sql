-- This file was mostly generated with an LLM, and it is fairly complex on purpose. OpenFloat has many
-- connected parts (auctions, bids, sales, credit, ratings, reports, follows, notifications), and we wanted
-- realistic demo data for all of them. The alternatives were a generator script like this one or a huge
-- file of hand-written rows, and we did not want the huge file.
--
-- All accounts use password: openfloat.
-- Users: 1 Rodrigo Dias, 2 Slavik, 3 Rodrigo Teixeira, 4 Pedro Meireles, then community traders
-- 5 frostbyte, 6 m0rena, 7 TapDancer, 8 kubix, 9 VandalVince, 10 dustyspray (blocked),
-- 11 a closed account (shown as "Deleted user") and 12 clutchnadia (invited, no password yet).
-- Administrators: 1 Rodrigo Dias, 2 Slavik, 3 Rodrigo Teixeira, 4 Pedro Meireles.
SET search_path TO lbaw2621, public;

INSERT INTO administrator (email, name, password_hash, created_at)
VALUES
  ('rodrigo.dias+admin@openfloat.rocks', 'Rodrigo Dias', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO', now() - interval '240 days'),
  ('slavik+admin@openfloat.rocks', 'Slavik', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO', now() - interval '240 days'),
  ('rodrigo.teixeira+admin@openfloat.rocks', 'Rodrigo Teixeira', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO', now() - interval '240 days'),
  ('pedro.meireles+admin@openfloat.rocks', 'Pedro Meireles', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO', now() - interval '240 days');

-- Users 1 to 11. The closed account (11) is closed further down, after its trades.
INSERT INTO user_account (email, display_name, password_hash, biography, picture, created_at)
VALUES
  ('rodrigo.dias@openfloat.rocks', 'Rodrigo Dias', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO',
    'Rifle skins and sticker crafts. Slowly finishing a Katowice 2014 collection.', '/images/avatars/rodrigo-dias.webp', now() - interval '230 days'),
  ('slavik@openfloat.rocks', 'Slavik', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO',
    'Knives and gloves, mostly. Always up for a fair trade.', '/images/avatars/slavik.webp', now() - interval '226 days'),
  ('rodrigo.teixeira@openfloat.rocks', 'Rodrigo Teixeira', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO',
    'Casual player. I trade a few skins on weekends.', '/images/avatars/rodrigo-teixeira.webp', now() - interval '221 days'),
  ('pedro.meireles@openfloat.rocks', 'Pedro Meireles', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO',
    'Old cases, rare stickers and the odd agent. Fair prices, quick replies.', '/images/avatars/pedro-meireles.webp', now() - interval '216 days'),
  ('frostbyte@openfloat.rocks', 'frostbyte', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO',
    'AWP main. Fast trades, no lowball offers please.', NULL, now() - interval '210 days'),
  ('m0rena@openfloat.rocks', 'm0rena', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO',
    'High tier only: knives, gloves and the occasional Dragon Lore.', NULL, now() - interval '200 days'),
  ('tapdancer@openfloat.rocks', 'TapDancer', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO',
    NULL, NULL, now() - interval '190 days'),
  ('kubix@openfloat.rocks', 'kubix', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO',
    'Sticker crafts and charms. Every craft is applied by me.', NULL, now() - interval '170 days'),
  ('vandalvince@openfloat.rocks', 'VandalVince', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO',
    NULL, NULL, now() - interval '150 days'),
  ('dustyspray@openfloat.rocks', 'dustyspray', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO',
    'Cheapest prices on the site!!', NULL, now() - interval '160 days'),
  ('lowpingjoao@openfloat.rocks', 'lowpingjoao', '$2y$10$AML8EfkiZNDBszj8ueKRpuaK32GgRMg6qFufFPnE8CpyG5dVPlQrO',
    'Selling my inventory, quitting the game.', NULL, now() - interval '175 days');

-- When each user traded in the past: from a few days after joining until they left
-- (dustyspray is blocked 2 days ago, lowpingjoao closes their account 25 days ago).
-- Weight is how often they show up as a buyer or seller.
CREATE TEMP TABLE trader (id bigint PRIMARY KEY, joined_days integer, left_days integer, weight integer);
INSERT INTO trader VALUES
  (1, 230, 0, 3), (2, 226, 0, 3), (3, 221, 0, 3), (4, 216, 0, 3), (5, 210, 0, 3), (6, 200, 0, 3),
  (7, 190, 0, 3), (8, 170, 0, 3), (9, 150, 0, 3), (10, 160, 3, 2), (11, 175, 26, 2);

-- Everyone tops up a little the day after joining.
INSERT INTO credit_movement (user_id, kind, amount, created_at)
SELECT u.id, 'top_up', t.amount, u.created_at + interval '1 day 3 hours'
FROM (VALUES (1, 500), (2, 2500), (3, 300), (4, 800), (5, 1500), (6, 5000),
  (7, 400), (8, 1000), (9, 600), (10, 300), (11, 700)) AS t (user_id, amount)
JOIN user_account u ON u.id = t.user_id;

SELECT setseed(0.2621);

-- Listings on today's market, with how long each has been up. Filled in further down.
CREATE TEMP TABLE live_listing (title text PRIMARY KEY, listing_id bigint NOT NULL, age interval NOT NULL);

-- Listing 1 and instance 1: Rodrigo Dias's Nightwish auction, still waiting for its first bid.
DO $$
DECLARE item bigint; created bigint;
BEGIN
  item := create_local_item(1, (
    SELECT v.id FROM item_variant v JOIN item i ON i.id = v.item_id
    WHERE i.catalogue_code = 'skin-405f5570d1f6' AND v.edition = 'normal'));
  INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear)
  SELECT s.id, v.id, a.slot, a.slot, a.wear
  FROM (VALUES ('sticker-326', 0, NULL::numeric), ('sticker-326', 1, 0.15)) AS a (code, slot, wear)
    JOIN item i ON i.catalogue_code = a.code
    JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal'
    JOIN item_snapshot s ON s.instance_id = item AND s.sealed_at IS NULL;
  created := create_listing_draft(1, item, 'auction', 'Nightwish with a NiP Kato 15 pair', 45,
    clock_timestamp() + interval '5 days', 'Two NiP Katowice 2015 stickers, the second one lightly scraped. Starting low.');
  PERFORM publish_listing(1, created);
  INSERT INTO live_listing VALUES ('Nightwish with a NiP Kato 15 pair', created, interval '2 days');
END
$$;

-- Six months of completed sales. Popular editions sell often, mid ones a handful of times,
-- and some listed items have no sales at all. Each edition drifts from an older price
-- (trend) towards its current base price. Columns: item, edition, current price, trend, sales, takes stickers.
CREATE TEMP TABLE sale_plan (
  id integer GENERATED ALWAYS AS IDENTITY, variant_id bigint, base numeric, trend numeric, craftable boolean,
  day integer, sold_at timestamptz, fixed_seller bigint, fixed_buyer bigint);

DO $$
DECLARE r record; vid bigint; day integer;
BEGIN
  -- The first two sales are recent ones between us, so they show near the top of the trades pages:
  -- Slavik sells Rodrigo Dias a Redline, then Rodrigo Dias sells Rodrigo Teixeira a Kill Confirmed.
  INSERT INTO sale_plan (variant_id, base, trend, craftable, day, sold_at, fixed_seller, fixed_buyer)
  SELECT v.id, f.base, 0, true, 1, now() - f.ago, f.seller, f.buyer
  FROM (VALUES ('skin-91a429af4a60', 32, interval '20 hours', 2, 1),
    ('skin-cf4c11689014', 61, interval '10 hours', 1, 3)) AS f (code, base, ago, seller, buyer)
  JOIN item i ON i.catalogue_code = f.code
  JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';

  FOR r IN
    SELECT * FROM (VALUES
      ('skin-91a429af4a60', 'normal', 30, 0.12, 24, true),    -- AK-47 Redline
      ('skin-bb633c21fc25', 'normal', 120, -0.08, 20, true),  -- AWP Asiimov
      ('skin-8e45a15cf7f5', 'normal', 150, 0.10, 18, true),   -- M4A1-S Printstream
      ('skin-09205674e246', 'normal', 70, 0.06, 18, true),    -- AK-47 Asiimov
      ('skin-32a30647e564', 'normal', 45, 0.15, 16, true),    -- Desert Eagle Printstream
      ('skin-cf4c11689014', 'normal', 60, -0.05, 15, true),   -- USP-S Kill Confirmed
      ('skin-405f5570d1f6', 'normal', 40, 0.08, 12, true),    -- AK-47 Nightwish
      ('crate-4846', 'normal', 0.30, -0.20, 14, false),       -- Recoil Case
      ('crate-4880', 'normal', 0.60, 0.10, 10, false),        -- Revolution Case
      ('crate-4904', 'normal', 0.60, 0.25, 8, false),         -- Kilowatt Case
      ('skin-91a429af4a60', 'stattrak', 70, 0.10, 6, true),
      ('skin-bb633c21fc25', 'stattrak', 260, -0.05, 4, true),
      ('skin-8e45a15cf7f5', 'stattrak', 320, 0.08, 5, true),
      ('skin-09205674e246', 'stattrak', 150, 0.05, 4, true),
      ('skin-32a30647e564', 'stattrak', 110, 0.10, 3, true),
      ('skin-b14c9f234bc5', 'normal', 200, 0.07, 6, true),    -- AK-47 Vulcan
      ('skin-b14c9f234bc5', 'stattrak', 500, 0.05, 2, true),
      ('skin-ba052cf18c66', 'normal', 60, -0.10, 6, true),    -- AK-47 Bloodsport
      ('skin-74e670c4b279', 'normal', 50, 0.05, 4, true),     -- AK-47 Neon Rider
      ('skin-1b3ca668024e', 'normal', 70, 0.12, 5, true),     -- AK-47 The Empress
      ('skin-5fd3ee42a6c4', 'normal', 350, 0.05, 3, true),    -- AK-47 Case Hardened
      ('skin-2599a8720f89', 'normal', 1200, 0.06, 2, true),   -- AK-47 Fire Serpent
      ('skin-69390026d135', 'normal', 500, 0.04, 2, true),    -- AWP Lightning Strike
      ('skin-f787cc672771', 'normal', 40, -0.06, 5, true),    -- AWP Hyper Beast
      ('skin-7b1ef066823d', 'normal', 30, 0.05, 4, true),     -- AWP Neo-Noir
      ('skin-e8144faeae9f', 'normal', 25, 0.05, 4, true),     -- M4A4 Neo-Noir
      ('skin-ca4eb6f53d0e', 'normal', 15, 0.10, 4, true),     -- M4A4 Desolate Space
      ('skin-02db706d8db0', 'normal', 60, 0.08, 4, true),     -- M4A1-S Golden Coil
      ('skin-7b1351c2adba', 'normal', 25, 0.03, 3, true),     -- M4A1-S Hyper Beast
      ('skin-c70df63bf30b', 'normal', 15, 0.05, 2, true),     -- FAMAS Commemoration
      ('skin-0770dabcd885', 'normal', 30, 0.04, 3, true),     -- USP-S Neo-Noir
      ('skin-7dc4b0b65850', 'normal', 15, 0.10, 5, true),     -- USP-S The Traitor
      ('skin-3901933d5e47', 'normal', 4, 0.05, 3, true),      -- USP-S Cortex
      ('skin-da5da69785da', 'normal', 1500, 0.05, 2, true),   -- Glock-18 Fade
      ('skin-c879dd5925b2', 'normal', 8, 0.05, 2, true),      -- Glock-18 Water Elemental
      ('skin-99526dbb85e6', 'normal', 3, 0.10, 6, true),      -- Glock-18 Umbral Rabbit
      ('skin-e30d23329629', 'normal', 600, 0.03, 2, true),    -- Desert Eagle Blaze
      ('skin-87ee5eacc505', 'normal', 40, 0.05, 3, true),     -- Desert Eagle Code Red
      ('skin-06e2ad662c73', 'normal', 10, 0.03, 3, true),     -- Five-SeveN Hyper Beast
      ('skin-feae180c4968', 'normal', 7, 0.08, 3, true),      -- MP9 Starlight Protector
      ('skin-c01d561550ed', 'normal', 6, 0.05, 3, true),      -- P90 Asiimov
      ('skin-657a59e6566b', 'normal', 2000, 0.06, 3, false),  -- Karambit Fade
      ('skin-d466b1683b88', 'normal', 2000, 0.04, 3, false),  -- Bayonet Doppler
      ('skin-6c3fbb89c658', 'normal', 1600, 0.05, 2, false),  -- Butterfly Knife Crimson Web
      ('skin-56ef5fcd4d5e', 'normal', 1500, 0.07, 3, false),  -- M9 Bayonet Lore
      ('skin-39fd4dd08be3', 'normal', 1200, 0.05, 3, false),  -- Talon Knife Slaughter
      ('skin-c6d244df9c44', 'normal', 600, 0.04, 3, false),   -- Flip Knife Marble Fade
      ('skin-0f571379fb57', 'normal', 500, 0.05, 3, false),   -- Skeleton Knife Case Hardened
      ('skin-c1ae7186f829', 'normal', 2400, 0.05, 2, false),  -- Sport Gloves Vice
      ('skin-be400920aea9', 'normal', 950, 0.04, 2, false),   -- Specialist Gloves Tiger Strike
      ('skin-509033032197', 'normal', 650, 0.04, 2, false),   -- Moto Gloves POW!
      ('skin-a4133c8cedcb', 'normal', 450, 0.05, 2, false),   -- Hand Wraps Cobalt Skulls
      ('sticker-37', 'normal', 900, 0.08, 3, false),          -- Crown (Foil)
      ('sticker-103', 'normal', 1500, 0.05, 2, false),        -- Howling Dawn
      ('sticker-108', 'normal', 300, 0.06, 3, false),         -- Headhunter (Foil)
      ('sticker-1941', 'normal', 150, 0.04, 3, false),        -- NiKo (Foil) Atlanta 2017
      ('sticker-31', 'normal', 40, 0.10, 3, false),           -- Bish (Holo)
      ('keychain-7', 'normal', 60, 0.15, 4, false),           -- Hot Howl
      ('keychain-16', 'normal', 45, 0.10, 3, false),          -- Hot Wurst
      ('keychain-11', 'normal', 20, 0.05, 3, false),          -- Diamond Dog
      ('keychain-9', 'normal', 15, 0.05, 2, false),           -- Lil' Monster
      ('agent-5308', 'normal', 25, 0.05, 3, false),           -- Special Agent Ava
      ('agent-4726', 'normal', 12, 0.05, 2, false),           -- Sir Bloody Miami Darryl
      ('patch-4557', 'normal', 6, 0.05, 2, false),            -- Howl patch
      ('key-1392', 'normal', 2.49, 0, 5, false),              -- Recoil Case Key
      ('key-1394', 'normal', 2.49, 0, 4, false),              -- Kilowatt Case Key
      ('crate-4001', 'normal', 100, 0.10, 2, false),          -- CS:GO Weapon Case
      ('crate-4006', 'normal', 250, 0.05, 1, false),          -- DreamHack 2013 Souvenir Package
      ('collectible-6001', 'genuine', 150, 0.05, 1, false)    -- Genuine Dust II Pin
    ) AS t (code, edition, base, trend, sales, craftable)
  LOOP
    SELECT v.id INTO vid FROM item_variant v JOIN item i ON i.id = v.item_id
    WHERE i.catalogue_code = r.code AND v.edition = r.edition::special_variant;
    FOR k IN 1..r.sales LOOP
      day := 1 + floor(177 * power(random(), 1.15))::integer;
      INSERT INTO sale_plan (variant_id, base, trend, craftable, day, sold_at)
      VALUES (vid, r.base, r.trend, r.craftable, day, date_trunc('day', now()) - make_interval(days => day)
        + make_interval(hours => 9 + floor(random() * 14)::integer, mins => floor(random() * 60)::integer));
    END LOOP;
  END LOOP;
END
$$;

-- Run the sales in date order through the normal functions. Weapons sometimes sell with a
-- sticker craft and a charm. A buyer short on credit tops up a few hours before buying,
-- so the credit statement never dips below zero. The sales are moved into the past afterwards.
CREATE TEMP TABLE sale_time (purchase_id bigint PRIMARY KEY, listing_id bigint NOT NULL,
  sold_at timestamptz NOT NULL, listed_at timestamptz NOT NULL);

DO $$
DECLARE
  r record; pool bigint[]; seller bigint; buyer bigint; item bigint; snap bigint; created bigint; sold bigint;
  name text; lo numeric; hi numeric; f numeric; price numeric; avail numeric; n integer; pick text;
  stickers text[] := ARRAY['sticker-1568', 'sticker-5275', 'sticker-6664', 'sticker-7885', 'sticker-7888',
    'sticker-7891', 'sticker-7895', 'sticker-3685', 'sticker-326', 'sticker-1747', 'sticker-31'];
  charms text[] := ARRAY['keychain-26', 'keychain-28', 'keychain-1', 'keychain-2', 'keychain-9'];
BEGIN
  SELECT array_agg(t.id) INTO pool FROM trader t, generate_series(1, t.weight);
  FOR r IN SELECT * FROM sale_plan ORDER BY fixed_seller IS NULL, sold_at LOOP
    seller := r.fixed_seller;
    WHILE seller IS NULL LOOP
      seller := pool[1 + floor(random() * array_length(pool, 1))::integer];
      IF NOT EXISTS (SELECT 1 FROM trader WHERE id = seller AND r.day < joined_days - 3 AND r.day > left_days) THEN
        seller := NULL;
      END IF;
    END LOOP;
    buyer := r.fixed_buyer;
    WHILE buyer IS NULL LOOP
      buyer := pool[1 + floor(random() * array_length(pool, 1))::integer];
      IF buyer = seller OR NOT EXISTS (SELECT 1 FROM trader WHERE id = buyer AND r.day < joined_days - 3 AND r.day > left_days) THEN
        buyer := NULL;
      END IF;
    END LOOP;

    SELECT i.name, i.min_float, i.max_float INTO name, lo, hi
    FROM item_variant v JOIN item i ON i.id = v.item_id WHERE v.id = r.variant_id;
    item := create_local_item(seller, r.variant_id);
    SELECT float_value INTO f FROM item_instance WHERE id = item;

    -- Older sales sit further from today's price, with a slow wave and a little noise.
    price := r.base * (1 - r.trend * r.day / 180.0) * (1 + 0.04 * sin(r.day / 12.0 + r.base)) * (0.95 + random() * 0.1);
    IF f IS NOT NULL AND hi > lo THEN
      price := price * (1.08 - 0.16 * (f - lo) / (hi - lo));
    END IF;

    IF r.craftable AND random() < 0.35 THEN
      SELECT id INTO snap FROM item_snapshot WHERE instance_id = item AND sealed_at IS NULL;
      n := 1 + floor(random() * 4)::integer;
      pick := stickers[1 + floor(random() * array_length(stickers, 1))::integer];
      FOR slot IN 0..n - 1 LOOP
        IF random() < 0.5 THEN
          pick := stickers[1 + floor(random() * array_length(stickers, 1))::integer];
        END IF;
        INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear)
        SELECT snap, v.id, slot, slot, CASE WHEN random() < 0.25 THEN round(random()::numeric * 0.4, 2) END
        FROM item_variant v JOIN item i ON i.id = v.item_id
        WHERE i.catalogue_code = pick AND v.edition = 'normal';
      END LOOP;
      IF random() < 0.4 THEN
        pick := charms[1 + floor(random() * array_length(charms, 1))::integer];
        INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, pattern_seed)
        SELECT snap, v.id, n, 0, floor(random() * 100000)::integer
        FROM item_variant v JOIN item i ON i.id = v.item_id
        WHERE i.catalogue_code = pick AND v.edition = 'normal';
      END IF;
      price := price * (1 + 0.03 * n);
    END IF;
    price := greatest(round(price, 2), 0.03);

    created := create_listing_draft(seller, item, 'fixed_price', name, price);
    PERFORM publish_listing(seller, created);
    avail := get_available_credit(buyer);
    IF avail < price THEN
      INSERT INTO credit_movement (user_id, kind, amount, created_at)
      VALUES (buyer, 'top_up', ceil((price - avail) / 50) * 50 + 50 * floor(random() * 6),
        r.sold_at - make_interval(hours => 1 + floor(random() * 30)::integer));
    END IF;
    sold := buy_listing(buyer, created, price);
    INSERT INTO sale_time VALUES (sold, created, r.sold_at,
      r.sold_at - make_interval(hours => 2 + floor(random() * 70)::integer));
  END LOOP;
END
$$;

-- Some buyers resold what they bought here, so those items change hands more than once.
-- The Glock Fade goes from m0rena to Rodrigo Dias and then to Rodrigo Teixeira.
-- Columns: item, edition, holder who bought it earlier, next buyer, title, price, how long ago it sold.
DO $$
DECLARE r record; copy bigint; created bigint; sold bigint; avail numeric;
BEGIN
  FOR r IN
    SELECT * FROM (VALUES
      ('skin-39fd4dd08be3', 'normal', 5, 2, 'Talon Knife Slaughter', 1180, interval '118 days'),
      ('skin-657a59e6566b', 'normal', 3, 8, 'Karambit Fade', 2040, interval '41 days'),
      ('skin-da5da69785da', 'normal', 6, 1, 'Glock-18 Fade', 1460, interval '47 days'),
      ('skin-da5da69785da', 'normal', 1, 3, 'Glock-18 Fade, bought here last month', 1495, interval '12 days')
    ) AS t (code, edition, holder, buyer, title, price, ago)
  LOOP
    SELECT c.id INTO copy
    FROM sale_time st
      JOIN purchase p ON p.id = st.purchase_id
      JOIN listing l ON l.id = p.listing_id
      JOIN item_snapshot s ON s.id = l.snapshot_id
      JOIN item_instance o ON o.id = s.instance_id
      JOIN item_variant v ON v.id = o.variant_id
      JOIN item i ON i.id = v.item_id
      JOIN item_instance c ON c.user_id = p.buyer_id AND c.available AND same_item(c, o)
    WHERE p.buyer_id = r.holder AND i.catalogue_code = r.code AND v.edition = r.edition::special_variant
      AND st.sold_at < now() - r.ago - interval '2 days'
    ORDER BY st.sold_at DESC LIMIT 1;
    IF copy IS NULL THEN
      RAISE EXCEPTION 'No earlier purchase of % by user %', r.code, r.holder;
    END IF;
    created := create_listing_draft(r.holder, copy, 'fixed_price', r.title, r.price);
    PERFORM publish_listing(r.holder, created);
    avail := get_available_credit(r.buyer);
    IF avail < r.price THEN
      INSERT INTO credit_movement (user_id, kind, amount, created_at)
      VALUES (r.buyer, 'top_up', ceil((r.price - avail) / 50) * 50 + 100, now() - r.ago - interval '5 hours');
    END IF;
    sold := buy_listing(r.buyer, created, r.price);
    INSERT INTO sale_time VALUES (sold, created, now() - r.ago, now() - r.ago - interval '1 day 6 hours');
  END LOOP;
END
$$;

-- Credit for the current market, added two weeks ago, before any of the open bids.
INSERT INTO credit_movement (user_id, kind, amount, created_at)
SELECT t.user_id, 'top_up', t.amount, now() - interval '14 days'
FROM (VALUES (1, 3500), (2, 6000), (3, 2500), (4, 3500), (5, 6000), (6, 12000),
  (7, 2000), (8, 5000), (9, 4000), (10, 500)) AS t (user_id, amount);

-- The market today. Popular editions have a few competing sellers; most weapons carry stickers
-- and a charm, agents carry patches. Stickers, patches, charms, cases and keys are also sold
-- on their own. Age is how long the listing has been up; auctions also have the time left.
-- The last four auctions end below, and the Neon Rider auction gets withdrawn.

DO $$
DECLARE r record; item bigint; snap bigint; created bigint; attached text[]; wears numeric[]; n integer;
BEGIN
  FOR r IN
    SELECT * FROM (VALUES
      -- seller, item, edition, kind, title, price, age, time left, description, stickers or patches, their wear, charm, charm pattern
      (1, 'skin-91a429af4a60', 'normal', 'fixed_price', 'Redline with 4x Apeks Paris 2023', 34, '6 days', NULL,
        'Matching Apeks craft along the magazine. Last one is a bit scraped.', '{sticker-6664,sticker-6664,sticker-6664,sticker-6664}', '{0,0,0,0.08}', 'keychain-26', 1203),
      (5, 'skin-91a429af4a60', 'normal', 'fixed_price', 'AK Redline, paper Kato 14 NaVi', 92, '3 days', NULL,
        'Natus Vincere Katowice 2014 on slot 1, slightly scraped. The other two are fresh.', '{sticker-69,sticker-5275,sticker-5275}', '{0.12,0,0}', NULL, NULL),
      (7, 'skin-91a429af4a60', 'normal', 'auction', 'Redline, starts low', 25, '2 days', '1 day 5 hours',
        'No stickers, no charm. Starting under market.', '{}', '{}', NULL, NULL),
      (2, 'skin-91a429af4a60', 'stattrak', 'fixed_price', 'StatTrak Redline, 3x FaZe Holo', 88, '4 days', NULL,
        'Three FaZe Clan Holo from Atlanta 2017, all clean.', '{sticker-1747,sticker-1747,sticker-1747}', '{0,0,0}', 'keychain-1', 551),
      (3, 'skin-bb633c21fc25', 'normal', 'fixed_price', 'AWP Asiimov, NiKo Foil on the scope', 159, '5 days', NULL,
        'NiKo (Foil) Atlanta 2017 on the scope, two NiP Katowice 2015 on the body.', '{sticker-1941,sticker-326,sticker-326}', '{0,0,0.05}', 'keychain-11', 4410),
      (6, 'skin-bb633c21fc25', 'normal', 'fixed_price', 'AWP Asiimov, no stickers', 118, '2 days', NULL,
        'Plain, priced to sell.', '{}', '{}', NULL, NULL),
      (8, 'skin-bb633c21fc25', 'normal', 'auction', 'AWP Asiimov, 4x Kato 14', 280, '3 days', '4 days',
        'Four paper Katowice 2014 team stickers: NaVi, Fnatic, NiP and Virtus.Pro. Hot Howl on the side.', '{sticker-69,sticker-55,sticker-71,sticker-77}', '{0.05,0.1,0,0.22}', 'keychain-7', 9001),
      (5, 'skin-bb633c21fc25', 'stattrak', 'auction', 'StatTrak AWP Asiimov', 240, '1 day', '6 days',
        'Counter at zero, swapped it from a friend.', '{sticker-3685,sticker-3685}', '{0,0.3}', 'keychain-2', 300),
      (2, 'skin-8e45a15cf7f5', 'normal', 'fixed_price', 'Printstream with Crown (Foil)', 245, '3 days', NULL,
        'Crown (Foil) in the best spot, no scratches. Serious buyers only.', '{sticker-37}', '{0}', 'keychain-11', 7712),
      (7, 'skin-8e45a15cf7f5', 'normal', 'fixed_price', 'M4A1-S Printstream, clean', 148, '5 days', NULL,
        'No stickers. Buy it now.', '{}', '{}', NULL, NULL),
      (9, 'skin-8e45a15cf7f5', 'normal', 'auction', 'Printstream + Hot Wurst', 140, '2 days', '2 days 6 hours',
        'Hot Wurst with a low pattern number.', '{sticker-7895,sticker-7888}', '{0,0}', 'keychain-16', 212),
      (10, 'skin-8e45a15cf7f5', 'stattrak', 'fixed_price', 'ST Printstream, 5x Headhunter', 520, '6 days', NULL,
        'Five Headhunter Foil, best price you will find!!', '{sticker-108,sticker-108,sticker-108,sticker-108,sticker-108}', '{0,0,0,0,0}', NULL, NULL),
      (1, 'skin-32a30647e564', 'normal', 'fixed_price', 'Deagle Printstream with That''s Bananas', 49, '2 days', NULL,
        '', '{sticker-1568}', '{0.4}', 'keychain-2', 777),
      (8, 'skin-32a30647e564', 'normal', 'fixed_price', 'Deagle Printstream, 3x Scorch Loop', 47, '1 day', NULL,
        'Scorch Loop matches the white and black.', '{sticker-7891,sticker-7891,sticker-7891}', '{0,0,0}', NULL, NULL),
      (3, 'skin-32a30647e564', 'stattrak', 'auction', 'StatTrak Deagle Printstream', 95, '1 day', '3 days',
        '', '{sticker-3685}', '{0}', 'keychain-9', 64),
      (4, 'skin-09205674e246', 'normal', 'fixed_price', 'AK-47 Asiimov, Headhunter craft', 115, '6 days', NULL,
        'Headhunter (Foil) on the magazine, the rest are fillers.', '{sticker-108,sticker-6664,sticker-6664}', '{0,0.1,0.1}', 'keychain-28', 20555),
      (5, 'skin-09205674e246', 'normal', 'fixed_price', 'AK-47 Asiimov', 69, '2 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (9, 'skin-09205674e246', 'normal', 'auction', 'AK Asiimov, Lil'' Monster charm', 65, '1 day', '5 hours',
        'Ends tonight.', '{sticker-5275,sticker-5275}', '{0.2,0.2}', 'keychain-9', 143),
      (7, 'skin-09205674e246', 'stattrak', 'fixed_price', 'StatTrak AK Asiimov', 155, '3 days', NULL,
        '', '{sticker-1747}', '{0}', NULL, NULL),
      (2, 'skin-cf4c11689014', 'normal', 'fixed_price', 'Kill Confirmed + Diamond Dog', 72, '4 days', NULL,
        'Diamond Dog hanging off the back, Boom Trail stickers.', '{sticker-7895,sticker-7895}', '{0,0}', 'keychain-11', 333),
      (6, 'skin-cf4c11689014', 'normal', 'fixed_price', 'USP-S Kill Confirmed', 58, '1 day', NULL,
        '', '{}', '{}', NULL, NULL),
      (8, 'skin-cf4c11689014', 'normal', 'auction', 'Kill Confirmed, 4x RpK', 55, '2 days', '2 days',
        'RpK Cologne 2016 x4, all fresh.', '{sticker-1568,sticker-1568,sticker-1568,sticker-1568}', '{0,0,0,0}', NULL, NULL),
      (3, 'skin-405f5570d1f6', 'normal', 'fixed_price', 'Nightwish, AdreN Foil pair', 46, '2 days', NULL,
        '', '{sticker-3685,sticker-3685}', '{0,0}', 'keychain-26', 50),
      (7, 'skin-405f5570d1f6', 'normal', 'fixed_price', 'AK-47 Nightwish', 39, '6 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (4, 'skin-405f5570d1f6', 'stattrak', 'auction', 'StatTrak Nightwish', 80, '2 days', '8 days',
        '', '{sticker-31}', '{0.15}', 'keychain-1', 12),
      (5, 'skin-99526dbb85e6', 'normal', 'fixed_price', 'Umbral Rabbit, 4x Copenhagen Flames', 4.5, '3 days', NULL,
        'Cheap craft for the pistol round.', '{sticker-5275,sticker-5275,sticker-5275,sticker-5275}', '{0,0,0,0}', NULL, NULL),
      (6, 'skin-b14c9f234bc5', 'normal', 'fixed_price', 'AK-47 Vulcan, NiKo Foil', 245, '5 days', NULL,
        '', '{sticker-1941}', '{0.03}', 'keychain-16', 4040),
      (8, 'skin-b14c9f234bc5', 'normal', 'auction', 'Vulcan, no reserve', 180, '1 day', '10 days',
        '', '{sticker-7888,sticker-7888}', '{0,0}', NULL, NULL),
      (2, 'skin-ba052cf18c66', 'normal', 'fixed_price', 'Bloodsport + Hot Hands', 66, '2 days', NULL,
        '', '{sticker-3685}', '{0}', 'keychain-28', 8811),
      (4, 'skin-74e670c4b279', 'normal', 'fixed_price', 'Neon Rider with Lil'' Ava', 54, '3 days', NULL,
        '', '{sticker-7885,sticker-7885}', '{0,0}', 'keychain-1', 222),
      (4, 'skin-74e670c4b279', 'stattrak', 'auction', 'StatTrak Neon Rider auction', 110, '4 days', '6 days',
        'Might keep it, we will see.', '{sticker-1747}', '{0}', NULL, NULL),
      (5, 'skin-1b3ca668024e', 'normal', 'fixed_price', 'The Empress, 3x FaZe Holo', 89, '5 days', NULL,
        '', '{sticker-1747,sticker-1747,sticker-1747}', '{0,0,0.07}', NULL, NULL),
      (3, 'skin-5fd3ee42a6c4', 'normal', 'auction', 'AK Case Hardened, blue top', 320, '3 days', '12 days',
        'Decent blue on the top side, check the inspect.', '{}', '{}', NULL, NULL),
      (6, 'skin-2599a8720f89', 'normal', 'fixed_price', 'AK-47 Fire Serpent', 1250, '7 days', NULL,
        'An old classic. Bish Holo on slot 4.', '{sticker-31}', '{0.3}', NULL, NULL),
      (8, 'skin-48e1c7c5df5e', 'normal', 'fixed_price', 'AK Slate, 5x Apeks', 4.4, '2 days', NULL,
        '', '{sticker-6664,sticker-6664,sticker-6664,sticker-6664,sticker-6664}', '{0,0,0,0,0}', 'keychain-26', 9),
      (2, 'skin-4f8d99d09ded', 'normal', 'auction', 'AWP Dragon Lore', 8500, '4 days', '21 days',
        'The holy grail. Clean, no stickers. Taking bids for three weeks.', '{}', '{}', NULL, NULL),
      (7, 'skin-8af685c49feb', 'normal', 'fixed_price', 'AWP Medusa', 2650, '10 days', NULL,
        'Paper NaVi Katowice 2014 on it, a bit worn.', '{sticker-69}', '{0.4}', NULL, NULL),
      (4, 'skin-69390026d135', 'normal', 'fixed_price', 'AWP Lightning Strike, NiP Kato 15 pair', 540, '4 days', NULL,
        '', '{sticker-326,sticker-326}', '{0,0}', NULL, NULL),
      (5, 'skin-f787cc672771', 'normal', 'fixed_price', 'AWP Hyper Beast + That''s Bananas', 45, '1 day', NULL,
        '', '{sticker-7888}', '{0}', 'keychain-2', 4821),
      (9, 'skin-f787cc672771', 'normal', 'auction', 'Hyper Beast AWP', 36, '1 day', '3 days',
        '', '{}', '{}', NULL, NULL),
      (3, 'skin-7b1ef066823d', 'normal', 'fixed_price', 'AWP Neo-Noir', 32, '2 days', NULL,
        '', '{sticker-1568,sticker-1568}', '{0.5,0.5}', NULL, NULL),
      (1, 'skin-8aacf99e7f2f', 'normal', 'auction', 'M4A4 Howl', 4200, '2 days', '14 days',
        'Contraband, it will never drop again. The NiP Katowice 2015 stickers have been on it since 2015.', '{sticker-326,sticker-326,sticker-326}', '{0.35,0.4,0.38}', NULL, NULL),
      (7, 'skin-e8144faeae9f', 'normal', 'fixed_price', 'M4A4 Neo-Noir', 27, '3 days', NULL,
        '', '{sticker-7891,sticker-7891}', '{0,0}', 'keychain-1', 61),
      (9, 'skin-ca4eb6f53d0e', 'normal', 'fixed_price', 'Desolate Space, 4x Apeks', 16, '5 days', NULL,
        'Cheaper if you add me on Discord: vandalvince#2211', '{sticker-6664,sticker-6664,sticker-6664,sticker-6664}', '{0,0,0,0}', NULL, NULL),
      (5, 'skin-02db706d8db0', 'normal', 'fixed_price', 'Golden Coil, Hot Howl charm', 98, '4 days', NULL,
        'The Hot Howl is the expensive part.', '{sticker-7885}', '{0}', 'keychain-7', 35000),
      (3, 'skin-7562e4bd91c7', 'normal', 'fixed_price', 'M4A1-S Hot Rod, NiKo Foil', 630, '6 days', NULL,
        'Hot Rod only comes in Factory New.', '{sticker-1941}', '{0}', NULL, NULL),
      (6, 'skin-0770dabcd885', 'normal', 'fixed_price', 'USP-S Neo-Noir, Diamond Dog', 48, '2 days', NULL,
        '', '{}', '{}', 'keychain-11', 4),
      (1, 'skin-7dc4b0b65850', 'normal', 'fixed_price', 'USP-S The Traitor', 16, '1 day', NULL,
        '', '{sticker-7895,sticker-7885}', '{0,0}', NULL, NULL),
      (7, 'skin-7dc4b0b65850', 'normal', 'auction', 'The Traitor, cheap start', 10, '1 day', '1 day',
        '', '{}', '{}', NULL, NULL),
      (5, 'skin-da5da69785da', 'normal', 'auction', 'Glock-18 Fade, 4x Bish Holo', 1400, '3 days', '9 days',
        '', '{sticker-31,sticker-31,sticker-31,sticker-31}', '{0,0,0,0}', 'keychain-16', 555),
      (2, 'skin-c879dd5925b2', 'normal', 'fixed_price', 'Water Elemental + Lil'' Monster', 22, '3 days', NULL,
        '', '{}', '{}', 'keychain-9', 3141),
      (8, 'skin-e30d23329629', 'normal', 'fixed_price', 'Desert Eagle Blaze', 610, '5 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (3, 'skin-87ee5eacc505', 'normal', 'fixed_price', 'Deagle Code Red', 42, '1 day', NULL,
        '', '{sticker-3685}', '{0}', NULL, NULL),
      (4, 'skin-c01d561550ed', 'normal', 'fixed_price', 'P90 Asiimov, 3x High Heat', 6.6, '2 days', NULL,
        '', '{sticker-7885,sticker-7885,sticker-7885}', '{0,0,0}', NULL, NULL),
      (5, 'skin-47412dd518bb', 'normal', 'auction', 'MAC-10 Silver, quick flip', 0.4, '1 hour', '12 minutes',
        '', '{}', '{}', NULL, NULL),
      (6, 'skin-657a59e6566b', 'normal', 'fixed_price', 'Karambit Fade', 2100, '4 days', NULL,
        'Great fade, inspect it.', '{}', '{}', NULL, NULL),
      (10, 'skin-657a59e6566b', 'normal', 'auction', 'Karambit Fade 100% fade', 1500, '3 days', '6 days',
        'Full fade, best pattern, cheapest on the site!!', '{}', '{}', NULL, NULL),
      (7, 'skin-d466b1683b88', 'normal', 'auction', 'Bayonet Doppler', 1850, '2 days', '5 days',
        'Phase 2, lots of pink.', '{}', '{}', NULL, NULL),
      (2, 'skin-6c3fbb89c658', 'normal', 'fixed_price', 'Butterfly Knife Crimson Web', 1680, '6 days', NULL,
        'The web on the blade is centred.', '{}', '{}', NULL, NULL),
      (9, 'skin-56ef5fcd4d5e', 'normal', 'fixed_price', 'M9 Bayonet Lore', 1540, '3 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (4, 'skin-56ef5fcd4d5e', 'normal', 'auction', 'M9 Lore auction, ends soon', 1400, '1 day', '2 hours',
        'Ending this evening, good luck.', '{}', '{}', NULL, NULL),
      (5, 'skin-39fd4dd08be3', 'normal', 'auction', 'Talon Knife Slaughter', 1100, '4 days', '30 days',
        'Taking bids for a month, no rush.', '{}', '{}', NULL, NULL),
      (3, 'skin-c6d244df9c44', 'normal', 'fixed_price', 'Flip Knife Marble Fade', 640, '2 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (8, 'skin-c6d244df9c44', 'normal', 'fixed_price', 'Flip Marble Fade, red tip', 720, '5 days', NULL,
        'Strong red tip, priced a bit over market for it.', '{}', '{}', NULL, NULL),
      (5, 'skin-c1ae7186f829', 'normal', 'fixed_price', 'Sport Gloves Vice', 2450, '8 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (3, 'skin-c1ae7186f829', 'normal', 'auction', 'Sport Gloves Vice, auction', 2200, '3 days', '7 days',
        'Starting under the buy-now price of the other Vice.', '{}', '{}', NULL, NULL),
      (9, 'skin-be400920aea9', 'normal', 'fixed_price', 'Specialist Gloves Tiger Strike', 990, '4 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (2, 'skin-ead101bfb2c9', 'normal', 'auction', 'Driver Gloves King Snake', 800, '1 day', '4 days',
        '', '{}', '{}', NULL, NULL),
      (6, 'skin-509033032197', 'normal', 'fixed_price', 'Moto Gloves POW!', 660, '2 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (4, 'agent-5308', 'normal', 'fixed_price', 'Agent Ava with the Howl patch', 33, '3 days', NULL,
        '', '{patch-4557}', '{}', NULL, NULL),
      (1, 'agent-4726', 'normal', 'fixed_price', 'Miami Darryl, Dragon and The Boss patches', 19, '4 days', NULL,
        '', '{patch-4554,patch-4551}', '{}', NULL, NULL),
      (6, 'agent-4711', 'normal', 'fixed_price', 'Cmdr. Mae with three patches', 14, '1 day', NULL,
        '', '{patch-4583,patch-4550,patch-4586}', '{}', NULL, NULL),
      (2, 'sticker-37', 'normal', 'fixed_price', 'Crown (Foil)', 920, '5 days', NULL,
        'Unapplied.', '{}', '{}', NULL, NULL),
      (8, 'sticker-37', 'normal', 'auction', 'Crown (Foil) sticker', 850, '2 days', '3 days',
        '', '{}', '{}', NULL, NULL),
      (5, 'sticker-103', 'normal', 'fixed_price', 'Howling Dawn', 1520, '6 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (3, 'sticker-108', 'normal', 'fixed_price', 'Headhunter (Foil)', 295, '2 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (4, 'sticker-60', 'normal', 'auction', 'iBUYPOWER Holo Kato 2014', 40000, '5 days', '25 days',
        'One of the rarest stickers in the game. Unapplied.', '{}', '{}', NULL, NULL),
      (6, 'sticker-1941', 'normal', 'fixed_price', 'NiKo (Foil) Atlanta 2017', 149, '1 day', NULL,
        '', '{}', '{}', NULL, NULL),
      (1, 'sticker_slab-37', 'normal', 'fixed_price', 'Crown (Foil) slab', 990, '3 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (7, 'keychain-7', 'normal', 'fixed_price', 'Hot Howl charm', 64, '2 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (3, 'keychain-11', 'normal', 'fixed_price', 'Diamond Dog', 19, '4 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (8, 'highlight-1', 'souvenir', 'fixed_price', 'chopper Double Kill highlight', 0.6, '1 day', NULL,
        '', '{}', '{}', NULL, NULL),
      (5, 'patch-4557', 'normal', 'fixed_price', 'Howl patch', 6.5, '3 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (6, 'crate-4846', 'normal', 'fixed_price', 'Recoil Case', 0.32, '2 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (3, 'crate-4904', 'normal', 'fixed_price', 'Kilowatt Case', 0.62, '1 day', NULL,
        '', '{}', '{}', NULL, NULL),
      (7, 'crate-4880', 'normal', 'fixed_price', 'Revolution Case', 0.6, '3 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (8, 'crate-4001', 'normal', 'auction', 'CS:GO Weapon Case, the first one', 90, '2 days', '6 days',
        'The original 2013 case.', '{}', '{}', NULL, NULL),
      (4, 'crate-4006', 'normal', 'fixed_price', 'DreamHack 2013 Souvenir Package', 265, '9 days', NULL,
        'Sealed since 2013.', '{}', '{}', NULL, NULL),
      (5, 'key-1392', 'normal', 'fixed_price', 'Recoil Case Key', 2.45, '2 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (1, 'key-1394', 'normal', 'fixed_price', 'Kilowatt Case Key', 2.5, '1 day', NULL,
        '', '{}', '{}', NULL, NULL),
      (6, 'collectible-6001', 'genuine', 'fixed_price', 'Genuine Dust II Pin', 155, '5 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (6, 'skin-91a429af4a60', 'stattrak', 'fixed_price', 'StatTrak Redline, no stickers', 74, '2 days', NULL,
        'Cheaper than the crafted ones, same skin.', '{}', '{}', NULL, NULL),
      (8, 'skin-09205674e246', 'stattrak', 'auction', 'StatTrak AK Asiimov auction', 130, '1 day', '3 days',
        '', '{sticker-7891}', '{0}', NULL, NULL),
      (9, 'skin-ba052cf18c66', 'normal', 'fixed_price', 'AK-47 Bloodsport, clean', 61, '3 days', NULL,
        'No stickers, no charm.', '{}', '{}', NULL, NULL),
      (9, 'skin-74e670c4b279', 'normal', 'auction', 'Neon Rider, no stickers', 45, '1 day', '2 days 12 hours',
        '', '{}', '{}', NULL, NULL),
      (2, 'skin-69390026d135', 'normal', 'auction', 'AWP Lightning Strike, plain', 480, '2 days', '6 days',
        'No stickers. Starting below the last few sales.', '{}', '{}', NULL, NULL),
      (4, 'skin-7b1ef066823d', 'normal', 'fixed_price', 'AWP Neo-Noir, 2x Boom Trail', 34, '4 days', NULL,
        '', '{sticker-7895,sticker-7895}', '{0,0}', NULL, NULL),
      (8, 'skin-e8144faeae9f', 'normal', 'auction', 'M4A4 Neo-Noir, Hot Howl charm', 40, '2 days', '1 day 20 hours',
        'The charm alone is worth most of the starting price.', '{}', '{}', 'keychain-7', 18800),
      (2, 'skin-ca4eb6f53d0e', 'normal', 'fixed_price', 'M4A4 Desolate Space', 14.5, '2 days', NULL,
        '', '{sticker-7885,sticker-7885}', '{0,0}', NULL, NULL),
      (3, 'skin-c879dd5925b2', 'normal', 'fixed_price', 'Glock Water Elemental', 9, '2 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (3, 'skin-99526dbb85e6', 'normal', 'fixed_price', 'Glock Umbral Rabbit', 3.2, '2 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (5, 'skin-87ee5eacc505', 'normal', 'fixed_price', 'Desert Eagle Code Red', 44, '3 days', NULL,
        '', '{sticker-1568}', '{0}', NULL, NULL),
      (6, 'skin-c01d561550ed', 'normal', 'fixed_price', 'P90 Asiimov', 5.9, '1 day', NULL,
        '', '{}', '{}', NULL, NULL),
      (5, 'skin-d466b1683b88', 'normal', 'fixed_price', 'Bayonet Doppler Phase 4', 2050, '3 days', NULL,
        'Phase 4, more blue than pink. Buy it now if the auction gets too expensive.', '{}', '{}', NULL, NULL),
      (9, 'agent-5308', 'normal', 'fixed_price', 'Special Agent Ava', 27, '1 day', NULL,
        '', '{}', '{}', NULL, NULL),
      (2, 'sticker-1941', 'normal', 'fixed_price', 'NiKo Foil, Atlanta 2017', 155, '3 days', NULL,
        'Unapplied.', '{}', '{}', NULL, NULL),
      (7, 'sticker-108', 'normal', 'auction', 'Headhunter (Foil), starts at 250', 250, '1 day', '2 days',
        '', '{}', '{}', NULL, NULL),
      (2, 'keychain-7', 'normal', 'auction', 'Hot Howl charm auction', 55, '1 day', '4 days',
        '', '{}', '{}', NULL, NULL),
      (9, 'keychain-11', 'normal', 'fixed_price', 'Diamond Dog charm', 21, '2 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (8, 'patch-4557', 'normal', 'fixed_price', 'Howl patch, unapplied', 6.2, '2 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (9, 'crate-4846', 'normal', 'fixed_price', 'Recoil Case from a weekly drop', 0.29, '1 day', NULL,
        '', '{}', '{}', NULL, NULL),
      (2, 'crate-4880', 'normal', 'fixed_price', 'Revolution Case, cheap', 0.58, '2 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (5, 'crate-4904', 'normal', 'fixed_price', 'Kilowatt Case drop', 0.65, '4 days', NULL,
        '', '{}', '{}', NULL, NULL),
      (6, 'key-1392', 'normal', 'fixed_price', 'Recoil key', 2.49, '1 day', NULL,
        '', '{}', '{}', NULL, NULL),
      (8, 'key-1394', 'normal', 'fixed_price', 'Kilowatt key, spare', 2.55, '3 days', NULL,
        '', '{}', '{}', NULL, NULL),
      -- These four end in the past further down.
      (3, 'skin-b14c9f234bc5', 'stattrak', 'auction', 'StatTrak Vulcan, Kato 15 NiP', 450, '10 days', '30 days',
        'Bright colours, the counter works. Starting at a fair price.', '{sticker-326}', '{0.1}', NULL, NULL),
      (6, 'skin-8e45a15cf7f5', 'stattrak', 'auction', 'StatTrak Printstream, 4x Apeks', 300, '11 days', '30 days',
        'Matching Apeks craft on a StatTrak Printstream.', '{sticker-6664,sticker-6664,sticker-6664,sticker-6664}', '{0,0,0,0}', 'keychain-26', 404),
      (4, 'skin-06e2ad662c73', 'normal', 'auction', 'Five-SeveN Hyper Beast, no reserve', 9, '8 days', '30 days',
        '', '{}', '{}', NULL, NULL),
      (7, 'skin-0f571379fb57', 'normal', 'auction', 'Skeleton Knife Case Hardened', 450, '12 days', '30 days',
        'Some blue on the blade, the rest is gold. Check the inspect.', '{}', '{}', NULL, NULL)
    ) AS t (seller, code, edition, kind, title, price, age, time_left, description, attached, wears, charm, charm_seed)
  LOOP
    item := create_local_item(r.seller, (
      SELECT v.id FROM item_variant v JOIN item i ON i.id = v.item_id
      WHERE i.catalogue_code = r.code AND v.edition = r.edition::special_variant));
    SELECT id INTO snap FROM item_snapshot WHERE instance_id = item AND sealed_at IS NULL;
    attached := r.attached::text[];
    wears := r.wears::numeric[];
    n := COALESCE(array_length(attached, 1), 0);
    -- Stickers and patches fill slots 0, 1, 2...; the charm goes after them in its own slot 0.
    INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear)
    SELECT snap, v.id, a.position - 1, a.position - 1, NULLIF(wears[a.position], 0)
    FROM unnest(attached) WITH ORDINALITY AS a (code, position)
      JOIN item i ON i.catalogue_code = a.code
      JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
    IF r.charm IS NOT NULL THEN
      INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, pattern_seed)
      SELECT snap, v.id, n, 0, r.charm_seed
      FROM item_variant v JOIN item i ON i.id = v.item_id
      WHERE i.catalogue_code = r.charm AND v.edition = 'normal';
    END IF;
    created := create_listing_draft(r.seller, item, r.kind::listing_kind, r.title, r.price,
      clock_timestamp() + r.time_left::interval, r.description);
    PERFORM publish_listing(r.seller, created);
    INSERT INTO live_listing VALUES (r.title, created, r.age::interval);
  END LOOP;
END
$$;

-- Buyers relisting the exact item they bought here earlier, so these listings show an item history.
-- Columns: seller who bought it, item, edition, kind, title, price, age, time left, description.
DO $$
DECLARE r record; copy bigint; created bigint;
BEGIN
  FOR r IN
    SELECT * FROM (VALUES
      (1, 'skin-5fd3ee42a6c4', 'normal', 'fixed_price', 'AK Case Hardened, gold with some blue', 395, '3 days', NULL,
        'Bought it here last month. Mostly gold, with a blue patch near the magazine.'),
      (1, 'skin-2599a8720f89', 'normal', 'auction', 'Fire Serpent, from my collection', 1150, '2 days', '5 days',
        'Had it for three months, the item history shows where it came from. Selling to fund Katowice 2014 stickers.'),
      (6, 'skin-6c3fbb89c658', 'normal', 'fixed_price', 'Butterfly Crimson Web, three webs', 1720, '4 days', NULL,
        'Bought it from Rodrigo Dias a few weeks ago. Three webs on the blade, one of them centred.'),
      (2, 'skin-39fd4dd08be3', 'normal', 'fixed_price', 'Talon Slaughter, two owners on OpenFloat', 1240, '5 days', NULL,
        'Bought from frostbyte a few months ago. Clean diamonds on the blade.'),
      (8, 'skin-657a59e6566b', 'normal', 'fixed_price', 'Karambit Fade, mostly pink', 2190, '3 days', NULL,
        'Pink and purple with a small yellow tip. The item history shows both earlier sales.'),
      (3, 'skin-da5da69785da', 'normal', 'fixed_price', 'Glock-18 Fade, three owners here', 1530, '2 days', NULL,
        'Bought from Rodrigo Dias, who bought it from m0rena. Full fade on the slide.'),
      (7, 'skin-509033032197', 'normal', 'fixed_price', 'Moto Gloves POW!, barely used', 690, '3 days', NULL,
        'Bought them here two months ago and hardly played with them.'),
      (3, 'skin-be400920aea9', 'normal', 'auction', 'Tiger Strike gloves, no reserve', 880, '2 days', '3 days 8 hours',
        'Relisting the pair I bought here two months ago. Starting under the buy-now price.'),
      (9, 'skin-02db706d8db0', 'normal', 'fixed_price', 'Golden Coil, bought here', 92, '1 day', NULL,
        'Selling to make room for a Printstream.'),
      (4, 'skin-0770dabcd885', 'normal', 'fixed_price', 'USP-S Neo-Noir', 34, '2 days', NULL,
        ''),
      (6, 'skin-e30d23329629', 'normal', 'auction', 'Deagle Blaze, bought here months ago', 560, '1 day', '9 days',
        'Starting under the buy-now price of the other Blaze.'),
      (8, 'skin-1b3ca668024e', 'normal', 'fixed_price', 'AK-47 The Empress', 79, '4 days', NULL,
        '')
    ) AS t (seller, code, edition, kind, title, price, age, time_left, description)
  LOOP
    SELECT c.id INTO copy
    FROM sale_time st
      JOIN purchase p ON p.id = st.purchase_id
      JOIN listing l ON l.id = p.listing_id
      JOIN item_snapshot s ON s.id = l.snapshot_id
      JOIN item_instance o ON o.id = s.instance_id
      JOIN item_variant v ON v.id = o.variant_id
      JOIN item i ON i.id = v.item_id
      JOIN item_instance c ON c.user_id = p.buyer_id AND c.available AND same_item(c, o)
    WHERE p.buyer_id = r.seller AND i.catalogue_code = r.code AND v.edition = r.edition::special_variant
      AND st.sold_at < now() - r.age::interval - interval '1 day'
    ORDER BY st.sold_at DESC LIMIT 1;
    IF copy IS NULL THEN
      RAISE EXCEPTION 'No earlier purchase of % by user %', r.code, r.seller;
    END IF;
    created := create_listing_draft(r.seller, copy, r.kind::listing_kind, r.title, r.price,
      clock_timestamp() + r.time_left::interval, r.description);
    PERFORM publish_listing(r.seller, created);
    INSERT INTO live_listing VALUES (r.title, created, r.age::interval);
  END LOOP;
END
$$;

-- The AWP Asiimov Rodrigo Dias sold to lowpingjoao left OpenFloat when that account closed.
-- TapDancer later got it in a Steam trade, imported it and lists it again.
DO $$
DECLARE original item_instance; item bigint; created bigint;
BEGIN
  SELECT o.* INTO original
  FROM purchase p
    JOIN listing_owner w ON w.listing_id = p.listing_id
    JOIN listing l ON l.id = p.listing_id
    JOIN item_snapshot s ON s.id = l.snapshot_id
    JOIN item_instance o ON o.id = s.instance_id
    JOIN item_variant v ON v.id = o.variant_id
    JOIN item i ON i.id = v.item_id
  WHERE p.buyer_id = 11 AND w.seller_id = 1 AND i.catalogue_code = 'skin-bb633c21fc25' AND v.edition = 'normal'
  ORDER BY p.id DESC LIMIT 1;
  IF original.id IS NULL THEN
    RAISE EXCEPTION 'No AWP Asiimov sale from Rodrigo Dias to lowpingjoao';
  END IF;
  INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed, origin, source_identity, asset_identifier)
  VALUES (7, original.variant_id, original.float_value, original.pattern_seed, 'steam', '76561198114263870', '41228593016')
  RETURNING id INTO item;
  INSERT INTO item_snapshot (instance_id, observed_name, tradable, marketable)
  VALUES (item, 'AWP | Asiimov (' || CASE get_exterior_from_float(original.float_value)
    WHEN 'factory_new' THEN 'Factory New' WHEN 'minimal_wear' THEN 'Minimal Wear' WHEN 'field_tested' THEN 'Field-Tested'
    WHEN 'well_worn' THEN 'Well-Worn' ELSE 'Battle-Scarred' END || ')', true, true);
  created := create_listing_draft(7, item, 'fixed_price', 'AWP Asiimov, back from Steam', 128, NULL,
    'Got it in a Steam trade and imported it. It turns out it was sold on OpenFloat before, see the item history.');
  PERFORM publish_listing(7, created);
  INSERT INTO live_listing VALUES ('AWP Asiimov, back from Steam', created, interval '1 day');
END
$$;

-- Follows come before the bids, so followers hear about them.
INSERT INTO auction_follow (user_id, listing_id)
SELECT f.user_id, l.listing_id
FROM (VALUES
  (1, 'Bayonet Doppler'), (1, 'Talon Knife Slaughter'), (1, 'AWP Dragon Lore'), (1, 'StatTrak Neon Rider auction'),
  (1, 'Sport Gloves Vice, auction'),
  (2, 'MAC-10 Silver, quick flip'), (2, 'Karambit Fade 100% fade'), (2, 'AWP Asiimov, 4x Kato 14'),
  (2, 'M9 Lore auction, ends soon'), (2, 'StatTrak Neon Rider auction'), (2, 'iBUYPOWER Holo Kato 2014'),
  (3, 'M4A4 Howl'), (3, 'Talon Knife Slaughter'), (3, 'AK Asiimov, Lil'' Monster charm'), (3, 'MAC-10 Silver, quick flip'),
  (3, 'Driver Gloves King Snake'),
  (4, 'AWP Dragon Lore'), (4, 'Bayonet Doppler'), (4, 'CS:GO Weapon Case, the first one'), (4, 'StatTrak Deagle Printstream'),
  (6, 'M4A4 Howl'), (7, 'Five-SeveN Hyper Beast, no reserve'), (8, 'AWP Dragon Lore'), (9, 'Bayonet Doppler'),
  (5, 'Skeleton Knife Case Hardened'),
  (1, 'Tiger Strike gloves, no reserve'), (1, 'Headhunter (Foil), starts at 250'),
  (5, 'Fire Serpent, from my collection'), (6, 'Fire Serpent, from my collection'), (9, 'Deagle Blaze, bought here months ago')
) AS f (user_id, title)
JOIN live_listing l ON l.title = f.title;

-- Bids in the order they happen. "auto" rows set an automatic bid limit instead of bidding:
-- Rodrigo Dias defends the Kato 14 AWP up to 400, and Pedro defends the Talon up to 1300
-- until Slavik goes past his limit.
DO $$
DECLARE r record; target bigint;
BEGIN
  FOR r IN
    SELECT * FROM (VALUES
      (1, 5, 'StatTrak Vulcan, Kato 15 NiP', 450, false), (2, 1, 'StatTrak Vulcan, Kato 15 NiP', 480, false),
      (3, 7, 'StatTrak Vulcan, Kato 15 NiP', 500, false), (4, 1, 'StatTrak Vulcan, Kato 15 NiP', 520, false),
      (5, 2, 'StatTrak Printstream, 4x Apeks', 300, false), (6, 8, 'StatTrak Printstream, 4x Apeks', 310, false),
      (7, 2, 'StatTrak Printstream, 4x Apeks', 330, false),
      (8, 3, 'Skeleton Knife Case Hardened', 450, false), (9, 9, 'Skeleton Knife Case Hardened', 470, false),
      (10, 3, 'Skeleton Knife Case Hardened', 500, false), (11, 9, 'Skeleton Knife Case Hardened', 520, false),
      (12, 1, 'AWP Asiimov, 4x Kato 14', 400, true), (13, 5, 'AWP Asiimov, 4x Kato 14', 300, false),
      (14, 6, 'AWP Asiimov, 4x Kato 14', 340, false), (15, 7, 'AWP Asiimov, 4x Kato 14', 380, false),
      (16, 4, 'Talon Knife Slaughter', 1300, true), (17, 8, 'Talon Knife Slaughter', 1150, false),
      (18, 2, 'Talon Knife Slaughter', 1200, false), (19, 2, 'Talon Knife Slaughter', 1290, false),
      (20, 2, 'Talon Knife Slaughter', 1320, false),
      (21, 2, 'Redline, starts low', 25, false), (22, 6, 'Redline, starts low', 27, false),
      (23, 2, 'Redline, starts low', 30, false), (24, 9, 'Redline, starts low', 31, false),
      (25, 3, 'StatTrak AWP Asiimov', 240, false), (26, 9, 'StatTrak AWP Asiimov', 255, false),
      (27, 4, 'Printstream + Hot Wurst', 140, false), (28, 2, 'Printstream + Hot Wurst', 150, false),
      (29, 4, 'Printstream + Hot Wurst', 165, false),
      (30, 1, 'AK Asiimov, Lil'' Monster charm', 65, false), (31, 6, 'AK Asiimov, Lil'' Monster charm', 70, false),
      (32, 1, 'AK Asiimov, Lil'' Monster charm', 74, false), (33, 8, 'AK Asiimov, Lil'' Monster charm', 80, false),
      (34, 2, 'Kill Confirmed, 4x RpK', 55, false),
      (35, 5, 'AK Case Hardened, blue top', 320, false), (36, 9, 'AK Case Hardened, blue top', 340, false),
      (37, 5, 'AK Case Hardened, blue top', 360, false),
      (38, 6, 'AWP Dragon Lore', 8500, false),
      (39, 5, 'M4A4 Howl', 4200, false), (40, 8, 'M4A4 Howl', 4350, false), (41, 5, 'M4A4 Howl', 4500, false),
      (42, 3, 'The Traitor, cheap start', 10, false), (43, 4, 'The Traitor, cheap start', 11, false),
      (44, 3, 'The Traitor, cheap start', 12.5, false),
      (45, 2, 'Glock-18 Fade, 4x Bish Holo', 1400, false),
      (46, 4, 'Karambit Fade 100% fade', 1500, false),
      (47, 6, 'Bayonet Doppler', 1850, false), (48, 2, 'Bayonet Doppler', 1900, false),
      (49, 6, 'Bayonet Doppler', 1950, false), (50, 2, 'Bayonet Doppler', 2000, false),
      (51, 1, 'M9 Lore auction, ends soon', 1400, false), (52, 8, 'M9 Lore auction, ends soon', 1425, false),
      (53, 1, 'M9 Lore auction, ends soon', 1450, false),
      (54, 6, 'Sport Gloves Vice, auction', 2200, false), (55, 9, 'Sport Gloves Vice, auction', 2250, false),
      (56, 3, 'Crown (Foil) sticker', 850, false), (57, 1, 'Crown (Foil) sticker', 870, false),
      (58, 9, 'CS:GO Weapon Case, the first one', 90, false), (59, 7, 'CS:GO Weapon Case, the first one', 95, false),
      (60, 9, 'CS:GO Weapon Case, the first one', 100, false),
      (61, 6, 'Fire Serpent, from my collection', 1150, false), (62, 9, 'Fire Serpent, from my collection', 1180, false),
      (63, 5, 'Tiger Strike gloves, no reserve', 880, false), (64, 1, 'Tiger Strike gloves, no reserve', 900, false),
      (65, 7, 'Tiger Strike gloves, no reserve', 930, false),
      (66, 4, 'Hot Howl charm auction', 55, false),
      (67, 3, 'Headhunter (Foil), starts at 250', 250, false), (68, 6, 'Headhunter (Foil), starts at 250', 260, false),
      (69, 3, 'Headhunter (Foil), starts at 250', 275, false),
      (70, 1, 'Neon Rider, no stickers', 45, false),
      (71, 4, 'M4A4 Neo-Noir, Hot Howl charm', 40, false),
      (72, 5, 'StatTrak AK Asiimov auction', 130, false), (73, 2, 'StatTrak AK Asiimov auction', 138, false),
      (74, 5, 'StatTrak AK Asiimov auction', 145, false), (75, 7, 'StatTrak AK Asiimov auction', 150, false)
    ) AS t (seq, bidder, title, amount, auto)
    ORDER BY seq
  LOOP
    SELECT listing_id INTO target FROM live_listing WHERE title = r.title;
    IF r.auto THEN
      PERFORM set_automatic_bid_limit(r.bidder, target, r.amount);
    ELSE
      PERFORM place_bid(r.bidder, target, r.amount);
    END IF;
  END LOOP;
END
$$;

-- Four auctions already ended: three with a winner and one without bids. Their deadline is
-- moved into the past (with the listing guard briefly off) and the scheduler's run closes them.
CREATE TEMP TABLE ended_auction (title text PRIMARY KEY, ended_ago interval NOT NULL);
INSERT INTO ended_auction VALUES
  ('StatTrak Vulcan, Kato 15 NiP', '3 days'), ('StatTrak Printstream, 4x Apeks', '5 days'),
  ('Five-SeveN Hyper Beast, no reserve', '1 day 2 hours'), ('Skeleton Knife Case Hardened', '6 days');

ALTER TABLE listing DISABLE TRIGGER listing_guard;
UPDATE listing l SET created_at = now() - t.age, published_at = now() - t.age + interval '3 minutes',
  deadline = now() - e.ended_ago
FROM ended_auction e JOIN live_listing t ON t.title = e.title
WHERE l.id = t.listing_id;
ALTER TABLE listing ENABLE TRIGGER listing_guard;

-- Closes those four and sends "ending soon" for the MAC-10 auction.
SELECT process_due_events();

-- Pedro withdraws his Neon Rider auction; its two followers are told.
SELECT delete_listing(4, (SELECT listing_id FROM live_listing WHERE title = 'StatTrak Neon Rider auction'));

-- Pedro (admin) stops dustyspray's Karambit auction after Slavik's report (see the reports below).
UPDATE listing SET state = 'stopped', ended_at = clock_timestamp(), stop_reason = 'Misleading fade percentage in the title.'
WHERE id = (SELECT listing_id FROM live_listing WHERE title = 'Karambit Fade 100% fade');

-- Rodrigo Teixeira (admin) then blocks dustyspray, which stops his other listing.
SELECT set_account_blocked(3, 10, true, 'Repeated misleading listings after a warning.');

-- Move everything above into the past. Purchases, credit, bids, events and moderation are
-- immutable, so lift that for this one backdating.
ALTER TABLE listing DISABLE TRIGGER listing_guard;
ALTER TABLE bid DISABLE TRIGGER immutable_bid;
ALTER TABLE purchase DISABLE TRIGGER immutable_purchase;
ALTER TABLE credit_movement DISABLE TRIGGER immutable_movement;
ALTER TABLE event DISABLE TRIGGER immutable_event_time;
ALTER TABLE moderation_action DISABLE TRIGGER immutable_moderation;

-- History sales: listed a few hours or days before they sold.
UPDATE listing l SET created_at = s.listed_at, published_at = s.listed_at + interval '4 minutes', ended_at = s.sold_at
FROM sale_time s WHERE l.id = s.listing_id;
-- Today's market: published when its age says.
UPDATE listing l SET created_at = now() - t.age, published_at = now() - t.age + interval '3 minutes'
FROM live_listing t WHERE l.id = t.listing_id;
-- Ended auctions end on their deadline; the withdrawn and stopped listings end when that happened.
UPDATE listing l SET ended_at = l.deadline
FROM ended_auction e JOIN live_listing t ON t.title = e.title WHERE l.id = t.listing_id;
UPDATE listing l SET ended_at = now() - c.ago, deleted_at = CASE WHEN l.deleted_at IS NOT NULL THEN now() - c.ago END
FROM (VALUES ('StatTrak Neon Rider auction', interval '1 day 4 hours'),
  ('Karambit Fade 100% fade', interval '1 day 20 hours'),
  ('ST Printstream, 5x Headhunter', interval '1 day 18 hours')) AS c (title, ago)
JOIN live_listing t ON t.title = c.title WHERE l.id = t.listing_id;
UPDATE moderation_action SET created_at = now() - interval '1 day 18 hours' WHERE kind = 'block_user' AND user_id = 10;

-- A sale happens when its listing ended, and moves credit at that moment.
UPDATE purchase p SET created_at = l.ended_at FROM listing l WHERE l.id = p.listing_id;
UPDATE credit_movement m SET created_at = p.created_at FROM purchase p WHERE m.purchase_id = p.id;

-- Bids spread over each auction's life, later ones closer together. An automatic answer
-- comes a few seconds after the bid it answers.
DO $$
DECLARE l record; b record; n integer; k integer; placed timestamptz; finish timestamptz;
BEGIN
  FOR l IN SELECT * FROM listing WHERE id IN (SELECT listing_id FROM bid) LOOP
    finish := least(COALESCE(l.ended_at, now()), l.deadline, now()) - interval '7 minutes';
    SELECT count(*) INTO n FROM bid WHERE listing_id = l.id
      AND (NOT automatic OR id = (SELECT min(id) FROM bid WHERE listing_id = l.id));
    k := 0;
    placed := NULL;
    FOR b IN SELECT * FROM bid WHERE listing_id = l.id ORDER BY id LOOP
      IF b.automatic AND placed IS NOT NULL THEN
        placed := placed + interval '4 seconds';
      ELSE
        k := k + 1;
        placed := l.published_at + (finish - l.published_at) * power(k::float8 / (n + 1), 0.6);
      END IF;
      UPDATE bid SET placed_at = placed WHERE id = b.id;
    END LOOP;
  END LOOP;
END
$$;

-- Events happen when the bid, sale or listing change did.
UPDATE event e SET created_at = b.placed_at FROM bid b WHERE e.reference = 'bid:' || b.id;
UPDATE event e SET created_at = p.created_at FROM purchase p WHERE e.purchase_id = p.id;
UPDATE event e SET created_at = l.ended_at FROM listing l
WHERE e.listing_id = l.id AND e.kind IN ('ended', 'winner', 'stopped');
UPDATE event e SET created_at = l.deleted_at FROM listing l WHERE e.listing_id = l.id AND e.kind = 'deleted';

ALTER TABLE moderation_action ENABLE TRIGGER immutable_moderation;
ALTER TABLE event ENABLE TRIGGER immutable_event_time;
ALTER TABLE credit_movement ENABLE TRIGGER immutable_movement;
ALTER TABLE purchase ENABLE TRIGGER immutable_purchase;
ALTER TABLE bid ENABLE TRIGGER immutable_bid;
ALTER TABLE listing ENABLE TRIGGER listing_guard;

-- Safety net: if anyone's balance would still dip below zero in date order, they topped up an hour before.
DO $$
DECLARE u bigint; m record; running numeric; extra numeric;
BEGIN
  FOR u IN SELECT id FROM user_account WHERE state = 'active' ORDER BY id LOOP
    running := 0;
    FOR m IN SELECT created_at, amount FROM credit_movement WHERE user_id = u ORDER BY created_at, id LOOP
      running := running + m.amount;
      IF running < 0 THEN
        extra := ceil(-running / 100) * 100 + 100;
        INSERT INTO credit_movement (user_id, kind, amount, created_at)
        VALUES (u, 'top_up', extra, m.created_at - interval '1 hour');
        running := running + extra;
      END IF;
    END LOOP;
  END LOOP;
END
$$;

-- Keep the notification panels readable: older history sales are not news.
DELETE FROM notification WHERE event_id IN (
  SELECT e.id FROM event e JOIN sale_time s ON s.purchase_id = e.purchase_id
  WHERE s.sold_at < now() - interval '3 days');
-- Anything older than eight hours has been read; the newest ones are still unread.
UPDATE notification n SET read_at = least(e.created_at + interval '3 hours', now())
FROM event e WHERE e.id = n.event_id AND e.created_at < now() - interval '8 hours';

-- Seller ratings on about one in eight past sales, plus two on the ended auctions.
INSERT INTO seller_rating (purchase_id, score, comment, created_at)
SELECT p.id, c.score, c.comment, least(p.created_at + make_interval(hours => 2 + (p.id % 40)::integer), now() - interval '1 hour')
FROM (
  SELECT p.*, row_number() OVER (ORDER BY p.id) AS n
  FROM purchase p JOIN sale_time s ON s.purchase_id = p.id
  WHERE p.id % 8 = 3
) p
JOIN (VALUES
  (1, 5, 'Fast and exactly as described.'), (2, 5, 'Smooth trade, would buy again.'),
  (3, 4, 'Good price. Took a while to list but all fine.'), (4, 5, 'The stickers look even better in game.'),
  (5, 5, 'Legit seller.'), (6, 3, 'Item was fine but the float was higher than I hoped.'),
  (7, 5, 'Great float for the price.'), (8, 4, 'All good.'),
  (9, 5, 'Super quick, thanks!'), (10, 2, 'Description said no scratches, one sticker is clearly scraped.'),
  (11, 5, 'Second time buying from them, always clean.'), (12, 4, 'Fair price.'),
  (13, 5, 'Exactly what I was looking for.'), (14, 1, 'Overpriced, and the charm was not the one in the photos.'),
  (15, 5, '10/10 craft.'), (16, 4, 'Nice item, a bit pricey.'),
  (17, 1, 'Seller is a clown and a thief, avoid at all costs!!!'), (18, 5, 'Instant, no issues.'),
  (19, 5, 'Thanks, enjoying it a lot.'), (20, 3, 'Okay trade, nothing special.'),
  (21, 5, 'Best price on the market at the time.'), (22, 4, 'Good communication.'),
  (23, 5, 'Looks amazing on the inspect.'), (24, 5, 'Clean, fast, recommended.'),
  (25, 4, 'Happy with it.'), (26, 5, 'Same as the pictures.'),
  (27, 2, 'It sold for less a week later. Not really the seller''s fault, but still.'), (28, 5, 'Great seller.'),
  (29, 4, 'Quick and easy.'), (30, 5, 'Would trade again.'),
  (31, 5, 'Nice pattern, thanks.'), (32, 3, 'Fine, but the title oversold the craft.'),
  (33, 5, 'Super friendly.'), (34, 4, 'Decent.'),
  (35, 5, 'All good, thanks!'), (36, 5, 'Top tier.'),
  (37, 4, 'Showed up instantly.'), (38, 5, 'Perfect.'),
  (39, 1, 'Wrong float in the description.'), (40, 5, 'Cheers!')
) AS c (n, score, comment) ON c.n = p.n;

INSERT INTO seller_rating (purchase_id, score, comment, created_at)
SELECT p.id, r.score, r.comment, p.created_at + interval '2 hours'
FROM (VALUES
  ('StatTrak Vulcan, Kato 15 NiP', 5, 'Won it fair and square, great colours.'),
  ('Skeleton Knife Case Hardened', 4, 'More gold than blue but as described.')
) AS r (title, score, comment)
JOIN live_listing t ON t.title = r.title
JOIN purchase p ON p.listing_id = t.listing_id;

-- Rodrigo Teixeira (admin) removes the insulting rating comment, keeping the score.
UPDATE seller_rating SET comment = NULL, redacted_at = least(created_at + interval '1 day', now())
WHERE comment = 'Seller is a clown and a thief, avoid at all costs!!!';
INSERT INTO moderation_action (administrator_id, kind, reason, listing_id, created_at)
SELECT 3, 'redact_rating', 'Personal attack in the rating comment.', p.listing_id, r.redacted_at
FROM seller_rating r JOIN purchase p ON p.id = r.purchase_id WHERE r.redacted_at IS NOT NULL;

-- Reports: one resolved by stopping the listing, one resolved by removing off-site contact
-- details, one dismissed, and three still open.
INSERT INTO listing_report (reporter_id, listing_id, reason, state, created_at, reviewer_id, reviewed_at, decision_reason)
SELECT r.reporter, t.listing_id, r.reason, r.state::report_state, now() - r.ago, r.reviewer, now() - r.reviewed_ago, r.decision
FROM (VALUES
  (2, 'Karambit Fade 100% fade', 'Title says 100% fade but the inspect shows a lot of yellow on the tip. Looks misleading.',
    'resolved', interval '2 days 3 hours', 4, interval '1 day 20 hours', 'Misleading fade claim. Listing stopped.'),
  (3, 'Desolate Space, 4x Apeks', 'The description asks buyers to contact them on Discord for a cheaper price.',
    'resolved', interval '2 days 6 hours', 1, interval '2 days', 'Removed the Discord contact from the description.'),
  (9, 'Redline with 4x Apeks Paris 2023', 'Fourth sticker is scraped and the title does not say so.',
    'dismissed', interval '4 days', 2, interval '3 days 20 hours', 'Sticker wear is shown in the item details. Nothing misleading.'),
  (8, 'Karambit Fade', 'Calls it a great fade but the picture looks mostly yellow. Please check.',
    'open', interval '20 hours', NULL, NULL, NULL),
  (1, 'Bayonet Doppler', 'Description says Phase 2, the image looks like Phase 4 to me.',
    'open', interval '9 hours', NULL, NULL, NULL),
  (2, 'StatTrak AWP Asiimov', 'Counter at zero and "swapped from a friend", could this be a stolen item?',
    'open', interval '3 hours', NULL, NULL, NULL)
) AS r (reporter, title, reason, state, ago, reviewer, reviewed_ago, decision)
JOIN live_listing t ON t.title = r.title;

-- The description redaction behind the second report.
UPDATE listing SET description = '', redacted_at = now() - interval '2 days'
WHERE id = (SELECT listing_id FROM live_listing WHERE title = 'Desolate Space, 4x Apeks');

-- Moderation history, spread across the four administrators.
INSERT INTO moderation_action (administrator_id, kind, reason, user_id, listing_id, created_at)
SELECT a.admin, a.kind::action_kind, a.reason, a.user_id, t.listing_id, now() - a.ago
FROM (VALUES
  (4, 'block_user', 'Chargeback dispute opened. Trading paused while we check.', 5, NULL, interval '82 days'),
  (4, 'unblock_user', 'Dispute closed in the user''s favour.', 5, NULL, interval '80 days'),
  (2, 'edit_user', 'Display name contained an insult, renamed to VandalVince.', 9, NULL, interval '40 days'),
  (2, 'close_user', 'Closed at the user''s request.', 11, NULL, interval '25 days'),
  (2, 'resolve_report', 'Sticker wear is shown in the item details. Nothing misleading.', NULL,
    'Redline with 4x Apeks Paris 2023', interval '3 days 20 hours'),
  (1, 'redact_listing', 'Off-platform contact details in the description.', NULL, 'Desolate Space, 4x Apeks', interval '2 days'),
  (1, 'resolve_report', 'Removed the Discord contact from the description.', NULL, 'Desolate Space, 4x Apeks', interval '2 days'),
  (4, 'stop_listing', 'Misleading fade percentage in the title.', NULL, 'Karambit Fade 100% fade', interval '1 day 20 hours'),
  (4, 'resolve_report', 'Misleading fade claim. Listing stopped.', NULL, 'Karambit Fade 100% fade', interval '1 day 20 hours')
) AS a (admin, kind, reason, user_id, title, ago)
LEFT JOIN live_listing t ON t.title = a.title
ORDER BY a.ago DESC;

-- lowpingjoao closed their account 25 days ago; their past trades and ratings stay, as "Deleted user".
SELECT close_account(11);
UPDATE user_account SET closed_at = now() - interval '25 days' WHERE id = 11;

-- Rodrigo Dias (admin) invited clutchnadia, who has not set a password yet.
SELECT invite_account(1, 'clutchnadia@openfloat.rocks', 'clutchnadia',
  '$2y$10$43aFnFRgXz2plvyDwtNl0OiQe8KKKfBghKGVJBcv53lQcKLrvrLwu',
  encode(sha256('openfloat-seed-invite'::bytea), 'hex'), 7 * 24 * 3600);

-- Rodrigo Dias's items copied from his real Steam inventory, with their real stickers, patches and charms.
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.235836, 855 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-42f5954907eb' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'M4A1-S | Nitro (Field-Tested)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-69', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
  ('sticker-77', 1, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
  ('sticker-55', 2, 2, 0.270825, NULL, NULL, NULL, NULL, NULL, NULL),
  ('sticker-69', 3, 3, 0.502914, NULL, NULL, NULL, NULL, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.20649, 897 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-cf4c11689014' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'USP-S | Kill Confirmed (Field-Tested)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('keychain-28', 0, 0, NULL, 18.973013, 0.751814, 3.988019, NULL, NULL, 44826)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.075435, 690 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-ba052cf18c66' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'AK-47 | Bloodsport (Minimal Wear)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-3685', 0, 3, NULL, 0.056446, 0.016637, NULL, -3, NULL, NULL),
  ('keychain-28', 1, 0, NULL, 7.98958, 0.724884, 1.812397, NULL, NULL, 71021)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.247101, 528 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-bb633c21fc25' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'AWP | Asiimov (Field-Tested)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-1747', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
  ('sticker-71', 1, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
  ('sticker-71', 2, 2, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
  ('sticker-1941', 3, 3, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
  ('sticker-326', 4, 3, NULL, 0.172529, -1.3e-05, NULL, 84, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.129405, 499 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-a8cc985f8710' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'SSG 08 | Memorial (Minimal Wear)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-6664', 0, 2, 0.64, -0.108453, -0.074192, NULL, 90, NULL, NULL),
  ('sticker-7895', 1, 0, NULL, 0.003985, -0.059819, NULL, 159, NULL, NULL),
  ('sticker-6664', 2, 2, 0.76, 0.12713, 0.018351, NULL, 30, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.040998, 199 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-d2229d2ac419' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'Tec-9 | Red Quartz (Factory New)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-6664', 0, 1, 0.58, 0.171479, -0.07824, NULL, 144, NULL, NULL),
  ('sticker-6664', 1, 4, 0.75, 0.255788, -0.057964, NULL, NULL, NULL, NULL),
  ('sticker-6664', 2, 4, 0.41, 0.176669, -0.093343, NULL, -180, NULL, NULL),
  ('sticker-6664', 3, 4, 0.78, 0.099129, -0.056179, NULL, NULL, NULL, NULL),
  ('sticker-6664', 4, 4, 0.41, 0.020118, -0.092074, NULL, 180, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.133324, 143 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-f2567cfebfb7' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'Galil AR | Control (Minimal Wear)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-6664', 0, 3, 0.71, -0.230121, -0.051194, NULL, -45, NULL, NULL),
  ('sticker-6664', 1, 2, 0.92, 0.321285, 0.016028, NULL, 135, NULL, NULL),
  ('sticker-6664', 2, 2, 0.92, 0.322036, -0.016449, NULL, -45, NULL, NULL),
  ('sticker-6664', 3, 2, 0.92, 0.379584, 0.014756, NULL, 135, NULL, NULL),
  ('sticker-6664', 4, 2, 0.93, 0.420385, 0.022173, NULL, -45, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.234581, 90 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-b10fdec34656' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'P250 | Asiimov (Field-Tested)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-6664', 0, 3, 0.73, -0.517827, -0.270081, NULL, -150, NULL, NULL),
  ('sticker-6664', 1, 3, 0.78, 0.022824, -0.326051, NULL, -87, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.038814, 419 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-ff8258cd7dac' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'M4A4 | Converter (Factory New)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-7891', 0, 3, NULL, -0.316422, 0.033168, NULL, 63, NULL, NULL),
  ('sticker-7888', 1, 3, NULL, -0.214302, 0.021263, NULL, -42, NULL, NULL),
  ('sticker-7885', 2, 3, NULL, -0.262869, 0.013351, NULL, -84, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, NULL, NULL FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'agent-4772' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'Lieutenant Rex Krikey | SEAL Frogman');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('patch-5087', 0, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, NULL, NULL FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'agent-4732' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'Number K | The Professionals');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('patch-4569', 0, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
  ('patch-4586', 1, 2, NULL, NULL, NULL, NULL, NULL, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.093798, 435 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-71b2f3cff45c' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'Glock-18 | Royal Legion (Minimal Wear)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-1568', 0, 1, 1, NULL, NULL, NULL, NULL, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';
INSERT INTO item_instance (user_id, variant_id, float_value, pattern_seed)
SELECT 1, v.id, 0.069495, 147 FROM item_variant v JOIN item i ON i.id = v.item_id
WHERE i.catalogue_code = 'skin-8f997b65f837' AND v.edition = 'normal';
INSERT INTO item_snapshot (instance_id, observed_name) VALUES (currval(pg_get_serial_sequence('item_instance', 'id')), 'Desert Eagle | Oxide Blaze (Factory New)');
INSERT INTO attachment (snapshot_id, variant_id, attachment_index, slot, wear, offset_x, offset_y, offset_z, rotation, scale, pattern_seed)
SELECT currval(pg_get_serial_sequence('item_snapshot', 'id')), v.id, a.attachment_index, a.slot, a.wear::numeric, a.x::numeric, a.y::numeric, a.z::numeric, a.rotation::numeric, a.scale::numeric, a.pattern::integer
FROM (VALUES
  ('sticker-5275', 0, 3, 0.49457, -0.126991, -0.036064, NULL, -93, NULL, NULL),
  ('sticker-5275', 1, 3, 0.503949, -0.111853, 0.026373, NULL, -93, NULL, NULL),
  ('sticker-5275', 2, 3, 0.469768, -0.13058, -0.003771, NULL, -93, NULL, NULL),
  ('sticker-5275', 3, 2, 0.414302, -0.414513, -0.033193, NULL, -93, NULL, NULL),
  ('sticker-5275', 4, 3, 0.373664, -0.146279, 0.021441, NULL, -93, NULL, NULL)
) AS a (code, attachment_index, slot, wear, x, y, z, rotation, scale, pattern)
JOIN item i ON i.catalogue_code = a.code
JOIN item_variant v ON v.item_id = i.id AND v.edition = 'normal';

-- Rodrigo Dias resells the Redline Slavik sold him (purchase 1) to Pedro Meireles, who lists it
-- again, so that listing shows an item history with two earlier sales.
DO $$
DECLARE created bigint; copy bigint;
BEGIN
  SELECT g.instance_id INTO copy FROM item_instance c, get_item_purchases(ARRAY[c.id]) g
  WHERE c.user_id = 1 AND c.available AND g.purchase_id = 1;
  created := create_listing_draft(1, copy, 'fixed_price', 'Redline, bought from Slavik', 38);
  PERFORM publish_listing(1, created);
  PERFORM buy_listing(4, created, 38);
  SELECT c.id INTO copy FROM item_instance c
  WHERE c.user_id = 4 AND c.available AND same_item(c, (SELECT i FROM item_instance i WHERE i.id = copy));
  created := create_listing_draft(4, copy, 'fixed_price', 'Redline with two previous owners', 45, NULL,
    'Bought from Rodrigo Dias, who bought it from Slavik. See the item history.');
  PERFORM publish_listing(4, created);
END
$$;

-- Two drafts Rodrigo Dias is still working on, made from those Steam items.
SELECT create_listing_draft(1, (
  SELECT s.instance_id FROM item_snapshot s JOIN item_instance i ON i.id = s.instance_id
  WHERE i.user_id = 1 AND s.sealed_at IS NULL AND s.observed_name = 'AWP | Asiimov (Field-Tested)'),
  'fixed_price', 'AWP Asiimov FT, FaZe Holo and NiKo Foil', 139, NULL,
  'FaZe Clan Holo and NiKo Foil from Atlanta 2017, two NiP Katowice 2014.');
SELECT create_listing_draft(1, (
  SELECT s.instance_id FROM item_snapshot s JOIN item_instance i ON i.id = s.instance_id
  WHERE i.user_id = 1 AND s.sealed_at IS NULL AND s.observed_name = 'AK-47 | Bloodsport (Minimal Wear)'),
  'auction', 'Bloodsport MW with Hot Hands', 55, clock_timestamp() + interval '7 days');

-- Pedro Meireles's price alert: any AWP | Asiimov at 140 credits or less. Publishing Rodrigo Dias's
-- Asiimov draft above (139 credits) sends him a notification.
SELECT create_price_alert(4, (SELECT id FROM item WHERE catalogue_code = 'skin-bb633c21fc25'),
  NULL, NULL, 140, NULL, NULL, NULL);

-- Rodrigo Dias waits for a cheaper iBUYPOWER Holo for his Katowice 2014 collection, and for
-- a Case Hardened AK with the 661 blue gem pattern.
SELECT create_price_alert(1, (SELECT id FROM item WHERE catalogue_code = 'sticker-60'),
  NULL, NULL, 30000, NULL, NULL, NULL);
SELECT create_price_alert(1, (SELECT id FROM item WHERE catalogue_code = 'skin-5fd3ee42a6c4'),
  'normal', NULL, 2500, NULL, NULL, 661);

ANALYZE;
