# CG BOD notification emails

Use Laravel Markdown mailables and the shared `mail::message` component for new notifications. These use the shared HTML theme and plain-text layout in `resources/views/vendor/mail`.

For workflow notifications, pass the corresponding `my_board.modules` key as `workflowModule` to `mail::message`. Use `emails.shared.workflow-notice` with a clear heading, a short explanation, the relevant facts, and an action button. Include the record reference and title, current status, due date or reporting period, and responsible person and department when those details apply and are available to the recipient. Omit empty fields.

Use the existing record or task route when its identifier is available. The action should open the authenticated page where the recipient can take the next step. When the record is unavailable, use the labelled module-register destination from `WorkflowEmailAction`. Use an action label that describes what the recipient can do. Keep account verification and password reset links specific to their existing security flows. Code-only messages should display the code and instructions.

Before shipping a new notification, render sample HTML and plain-text versions without sending mail. Verify the displayed details and action destination for the intended recipient role, including any module-register fallback.
