# MySiteAgent — AI Chatbot for WordPress

MySiteAgent is a WordPress plugin that adds an intelligent AI-powered chatbot to your website. Visitors can ask questions about your site and get instant, accurate answers — based only on your actual page content.

---

## Features

- **AI-Powered Responses** — Uses OpenRouter's free AI models to answer visitor questions
- **Site-Aware** — The bot only answers based on your own page content, never makes things up
- **ACF Pro Support** — Reads Advanced Custom Fields content automatically
- **Conversation Memory** — Remembers the full chat session so visitors can ask follow-up questions
- **Chat History** — Previous messages are restored when a visitor returns to the page
- **Custom Branding** — Set your own chatbot name, welcome message, and admin sidebar label
- **Page Selection** — Choose which pages the bot reads: all pages or specific ones
- **Configurable AI Model** — Switch to any OpenRouter model from the settings panel
- **Mobile Responsive** — Chat widget adapts to all screen sizes
- **Clean Uninstall** — Optional setting to delete all data on uninstall

---

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- An [OpenRouter](https://openrouter.ai) API key (free)
- Advanced Custom Fields Pro (optional — supported automatically if active)

---

## Installation

1. Download the plugin ZIP file
2. Go to **WordPress Admin → Plugins → Add New → Upload Plugin**
3. Upload the ZIP and click **Install Now**
4. Click **Activate Plugin**

---

## Setup

### 1. Get a Free API Key
- Go to [https://openrouter.ai/settings/keys](https://openrouter.ai/settings/keys)
- Create a free account and generate an API key

### 2. Configure the Plugin
Go to **MySiteAgent → Settings** in your WordPress admin sidebar and fill in:

| Setting | Description |
|---|---|
| **OpenRouter API Key** | Paste your API key here |
| **AI Model** | The OpenRouter model ID to use (default is free) |
| **Chatbot Name** | Name shown in the chat header and admin sidebar |
| **Welcome Message** | The first message visitors see when they open the chat |
| **Include All Published Pages** | Let the bot read all your pages automatically |
| **Select Pages Manually** | Choose specific pages for the bot to know about |
| **Delete Data on Uninstall** | If checked, all chat logs and settings are deleted when the plugin is removed |

### 3. Test It
Visit your website — a chat bubble appears in the bottom-right corner. Click it and ask a question about your site.

---

## How It Works

```
Visitor asks a question
        ↓
Plugin reads your selected pages (including ACF fields)
        ↓
Builds a system prompt with your site content
        ↓
Sends the conversation to OpenRouter AI
        ↓
AI responds based only on your content
        ↓
Answer displayed in the chat widget
```

---

## Changing the AI Model

The default model is a free Nvidia Nemotron model via OpenRouter. If you experience slow responses, you can switch to a faster free model:

1. Go to **MySiteAgent → Settings → AI Model**
2. Replace the model ID with any free model from [openrouter.ai/models](https://openrouter.ai/models)

**Recommended free alternatives:**
- `meta-llama/llama-3.1-8b-instruct:free` — fast and accurate
- `google/gemma-3-4b-it:free` — lightweight and quick

---

## Chat Logs

Every conversation is saved to your WordPress database (`wp_sw_chat_logs`). Each entry stores:
- Session ID (per visitor)
- Visitor message
- AI response
- Timestamp

---

## Uninstalling

- **Deactivating** the plugin keeps all data safe
- **Deleting** the plugin only removes data if **Delete Data on Uninstall** is checked in settings

---

## License

GPL v2 or later
