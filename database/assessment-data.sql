-- ============================================================
-- HelpDesk Lite - Synthetic assessment demonstration data
-- ============================================================
-- This is to be run AFTER importing schema.infinityfree.sql / (or schema.sql)
-- and AFTER creating the four evaluation accounts through the app.
--
-- existing active accounts by email and verifies their roles.
--
-- The ticket numbers are deliberately distinct and inserts are
-- idempotent: re-running the script will not duplicate these tickets
-- or comments.
-- ============================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- accounts created through the HelpDesk Lite application.
SET @admin_email       = 'admin@helpdesklite.com';
SET @agent_email       = 'amoyforbes@helpdesklite.com';
SET @requester1_email  = 'petagayesimpson@helpdesklite.com';
SET @requester2_email  = 'lincolnblackstock@helpdesklite.com';

-- Look up account IDs while checking the expected roles and status.
SET @admin_id := NULL;
SELECT id INTO @admin_id
FROM users
WHERE email COLLATE utf8mb4_unicode_ci = @admin_email COLLATE utf8mb4_unicode_ci
  AND role = 'admin'
  AND status = 'active'
LIMIT 1;

SET @agent_id := NULL;
SELECT id INTO @agent_id
FROM users
WHERE email COLLATE utf8mb4_unicode_ci = @agent_email COLLATE utf8mb4_unicode_ci
  AND role = 'agent'
  AND status = 'active'
LIMIT 1;

SET @requester1_id := NULL;
SELECT id INTO @requester1_id
FROM users
WHERE email COLLATE utf8mb4_unicode_ci = @requester1_email COLLATE utf8mb4_unicode_ci
  AND role = 'requester'
  AND status = 'active'
LIMIT 1;

SET @requester2_id := NULL;
SELECT id INTO @requester2_id
FROM users
WHERE email COLLATE utf8mb4_unicode_ci = @requester2_email COLLATE utf8mb4_unicode_ci
  AND role = 'requester'
  AND status = 'active'
LIMIT 1;

SET @accounts_ready := IF(
    @admin_id IS NOT NULL
    AND @agent_id IS NOT NULL
    AND @requester1_id IS NOT NULL
    AND @requester2_id IS NOT NULL,
    1,
    0
);


SELECT
    CASE
        WHEN @accounts_ready = 1 THEN 'READY: all four active evaluation accounts were found with the expected roles.'
        ELSE 'STOP: one or more account emails were not found, inactive, or have an unexpected role. Replace the email values and run again.'
    END AS account_preflight,
    @admin_id AS administrator_id,
    @agent_id AS support_agent_id,
    @requester1_id AS requester1_id,
    @requester2_id AS requester2_id;

START TRANSACTION;

-- Ticket 1: Open, unassigned, high priority.
INSERT INTO tickets (
    ticket_number, requester_id, assigned_to, subject, description,
    category, priority, status, created_at, updated_at
)
SELECT
    'HD-900101', @requester1_id, NULL,
    'Unable to access the staff portal',
    'The staff portal displays an access error after the requester signs in. The issue occurs on more than one browser. Please check the account access configuration.',
    'Account Access', 'High', 'Open',
    DATE_SUB(NOW(), INTERVAL 2 DAY),
    DATE_SUB(NOW(), INTERVAL 2 DAY)
FROM DUAL
WHERE @accounts_ready = 1
  AND NOT EXISTS (
      SELECT 1 FROM tickets WHERE ticket_number = 'HD-900101'
  );

-- Ticket 2: In progress and assigned to the support agent.
INSERT INTO tickets (
    ticket_number, requester_id, assigned_to, subject, description,
    category, priority, status, created_at, updated_at
)
SELECT
    'HD-900102', @requester1_id, @agent_id,
    'Desktop email is not synchronizing',
    'The desktop email client is not displaying recently received messages. Webmail is accessible. Please investigate the client synchronization settings.',
    'Email', 'Medium', 'In Progress',
    DATE_SUB(NOW(), INTERVAL 1 DAY),
    DATE_SUB(NOW(), INTERVAL 3 HOUR)
FROM DUAL
WHERE @accounts_ready = 1
  AND NOT EXISTS (
      SELECT 1 FROM tickets WHERE ticket_number = 'HD-900102'
  );

-- Ticket 3: Resolved and assigned to the support agent.
INSERT INTO tickets (
    ticket_number, requester_id, assigned_to, subject, description,
    category, priority, status, created_at, updated_at
)
SELECT
    'HD-900103', @requester2_id, @agent_id,
    'VPN connection fails when working remotely',
    'The VPN client fails to establish a connection from the home network. The requester can access the internet, but cannot connect to internal resources.',
    'Network', 'Urgent', 'Resolved',
    DATE_SUB(NOW(), INTERVAL 4 DAY),
    DATE_SUB(NOW(), INTERVAL 2 DAY)
FROM DUAL
WHERE @accounts_ready = 1
  AND NOT EXISTS (
      SELECT 1 FROM tickets WHERE ticket_number = 'HD-900103'
  );

-- Ticket 4: Closed and assigned to the support agent.
INSERT INTO tickets (
    ticket_number, requester_id, assigned_to, subject, description,
    category, priority, status, created_at, updated_at
)
SELECT
    'HD-900104', @requester2_id, @agent_id,
    'Request access to the shared printer',
    'The requester needs access to the shared office printer from their workstation. Please verify the printer mapping and access permissions.',
    'Hardware', 'Low', 'Closed',
    DATE_SUB(NOW(), INTERVAL 6 DAY),
    DATE_SUB(NOW(), INTERVAL 3 DAY)
FROM DUAL
WHERE @accounts_ready = 1
  AND NOT EXISTS (
      SELECT 1 FROM tickets WHERE ticket_number = 'HD-900104'
  );

-- Conversation for ticket 1.
INSERT INTO ticket_comments (ticket_id, user_id, body, is_internal, created_at)
SELECT t.id, @requester1_id,
       'I can reproduce the access error after entering my account credentials.',
       FALSE, DATE_ADD(t.created_at, INTERVAL 30 MINUTE)
FROM tickets AS t
WHERE t.ticket_number = 'HD-900101'
  AND @accounts_ready = 1
  AND NOT EXISTS (
      SELECT 1 FROM ticket_comments AS c
      WHERE c.ticket_id = t.id
        AND c.user_id = @requester1_id
        AND c.body = 'I can reproduce the access error after entering my account credentials.'
  );

INSERT INTO ticket_comments (ticket_id, user_id, body, is_internal, created_at)
SELECT t.id, @agent_id,
       'The request has been received. The account access settings are being reviewed.',
       FALSE, DATE_ADD(t.created_at, INTERVAL 1 HOUR)
FROM tickets AS t
WHERE t.ticket_number = 'HD-900101'
  AND @accounts_ready = 1
  AND NOT EXISTS (
      SELECT 1 FROM ticket_comments AS c
      WHERE c.ticket_id = t.id
        AND c.user_id = @agent_id
        AND c.body = 'The request has been received. The account access settings are being reviewed.'
  );

-- Conversation for ticket 2.
INSERT INTO ticket_comments (ticket_id, user_id, body, is_internal, created_at)
SELECT t.id, @requester1_id,
       'Webmail continues to work, but the desktop client is still not synchronizing.',
       FALSE, DATE_ADD(t.created_at, INTERVAL 1 HOUR)
FROM tickets AS t
WHERE t.ticket_number = 'HD-900102'
  AND @accounts_ready = 1
  AND NOT EXISTS (
      SELECT 1 FROM ticket_comments AS c
      WHERE c.ticket_id = t.id
        AND c.user_id = @requester1_id
        AND c.body = 'Webmail continues to work, but the desktop client is still not synchronizing.'
  );

INSERT INTO ticket_comments (ticket_id, user_id, body, is_internal, created_at)
SELECT t.id, @agent_id,
       'The email profile has been reviewed. Please restart the client and confirm whether synchronization resumes.',
       FALSE, DATE_ADD(t.created_at, INTERVAL 2 HOUR)
FROM tickets AS t
WHERE t.ticket_number = 'HD-900102'
  AND @accounts_ready = 1
  AND NOT EXISTS (
      SELECT 1 FROM ticket_comments AS c
      WHERE c.ticket_id = t.id
        AND c.user_id = @agent_id
        AND c.body = 'The email profile has been reviewed. Please restart the client and confirm whether synchronization resumes.'
  );

-- Conversation for ticket 3.
INSERT INTO ticket_comments (ticket_id, user_id, body, is_internal, created_at)
SELECT t.id, @requester2_id,
       'The VPN connection is now working from the home network. Thank you for the assistance.',
       FALSE, DATE_ADD(t.created_at, INTERVAL 1 DAY)
FROM tickets AS t
WHERE t.ticket_number = 'HD-900103'
  AND @accounts_ready = 1
  AND NOT EXISTS (
      SELECT 1 FROM ticket_comments AS c
      WHERE c.ticket_id = t.id
        AND c.user_id = @requester2_id
        AND c.body = 'The VPN connection is now working from the home network. Thank you for the assistance.'
  );

INSERT INTO ticket_comments (ticket_id, user_id, body, is_internal, created_at)
SELECT t.id, @agent_id,
       'The VPN configuration was reviewed and the connection issue has been resolved.',
       FALSE, DATE_ADD(DATE_ADD(t.created_at, INTERVAL 1 DAY), INTERVAL 1 HOUR)
FROM tickets AS t
WHERE t.ticket_number = 'HD-900103'
  AND @accounts_ready = 1
  AND NOT EXISTS (
      SELECT 1 FROM ticket_comments AS c
      WHERE c.ticket_id = t.id
        AND c.user_id = @agent_id
        AND c.body = 'The VPN configuration was reviewed and the connection issue has been resolved.'
  );

-- Conversation for ticket 4.
INSERT INTO ticket_comments (ticket_id, user_id, body, is_internal, created_at)
SELECT t.id, @agent_id,
       'Printer access was configured and tested successfully. The request is now closed.',
       FALSE, DATE_ADD(t.created_at, INTERVAL 1 DAY)
FROM tickets AS t
WHERE t.ticket_number = 'HD-900104'
  AND @accounts_ready = 1
  AND NOT EXISTS (
      SELECT 1 FROM ticket_comments AS c
      WHERE c.ticket_id = t.id
        AND c.user_id = @agent_id
        AND c.body = 'Printer access was configured and tested successfully. The request is now closed.'
  );

COMMIT;

-- Final result summary. Four rows should appear when all accounts matched.
SELECT
    t.ticket_number,
    t.subject,
    t.priority,
    t.status,
    requester.name AS requester,
    agent.name AS assigned_agent,
    COUNT(c.id) AS comment_count
FROM tickets AS t
INNER JOIN users AS requester ON requester.id = t.requester_id
LEFT JOIN users AS agent ON agent.id = t.assigned_to
LEFT JOIN ticket_comments AS c ON c.ticket_id = t.id
WHERE t.ticket_number IN (
    'HD-900101', 'HD-900102', 'HD-900103', 'HD-900104'
)
GROUP BY
    t.id, t.ticket_number, t.subject, t.priority, t.status,
    requester.name, agent.name
ORDER BY t.ticket_number;
