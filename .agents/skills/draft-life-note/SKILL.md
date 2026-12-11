---
name: draft-life-note
description: "Writes first draft note for a travel trip. Activate when working with `resources/views/life/trips/*.blade.php` files which don't have Russian or English text for every `IMG_xxxx.yyy` image."
---

# Life note writer

## What is a Unit?

A **unit** is the combination of:

1. A photo description (Russian + English text)
2. The corresponding `IMG_xxxx.yyy` filename

**CRITICAL RULE:** You MUST finish the entire unit (write the description to the file) before moving on to the next photo. Do NOT accumulate multiple descriptions in memory—all pending writes will be lost if the process hangs.

## Context and Style

The author acts as an experienced **Urban Observer**. The tone is **neutral, concise, and informative**, occasionally spiced with **dry humor or irony**. The author is not a typical "tourist" admiring views, but rather an inspector of how the city functions.

**Key characteristics:**

- **Genre:** Urban exploration / Travel log / Infrastructure review.
- **Vibe:** "How does this work?", "How much does it cost?", "Why is this here?", rather than "Look how beautiful this is."
- **Evolution:** Consistent style since 2007.
- **Concrete language:** Describe what is actually in the frame instead of falling back on generic filler labels.

## Usage Guide

Your goal is to transform a raw list of image filenames into a structured first draft.

### 1. Context Gathering (Crucial)

Before analyzing any images, you **must** establish the context of the destination.

1. **Identify the City:** Parse the current filename (e.g., `berlin_2016.blade.php` -> `berlin`).
2. **Find Previous Visits:** Search for other files in `resources/views/life/trips/` that start with the same city name (e.g., `berlin_2017_05.blade.php`, `berlin_2019.blade.php`).
3. **Read & Digest:** Read those files to understand:
   3.1. What has already been described? (Do not repeat descriptions of the TV Tower if it was covered in 2016).
   3.2. What was the vibe back then?
   3.3. **Goal:** Your new notes should focus on *what changed* or *new details* not previously noticed.
4. **Global Context:** Keep in mind your knowledge of other cities. If a trash can looks like one in Tokyo, or a metro gate reminds you of Paris, **make that connection**.

### 2. Analyze the Image

For each image (`IMG_xxxx.yyy`), read it visually and check its metadata (see `exiftool` usage below). Real images are available in `~/Downloads/buffer/` folder (for example, `IMG_1234.jpeg` is available as `~/Downloads/buffer/IMG_1234.jpeg`).

**What to look for (Topics of Interest):**

- **Public Transport:** Interiors (seats, screens), ticket machines (interface, price), stations, navigation signage, bus stops.
- **Road Infrastructure:** Signs, markings, traffic lights, surface quality (tiles vs asphalt), curbs, parking meters.
- **Urban Furniture:** Benches, manholes, trash cans/recycling, fences, mailboxes, intercoms.
- **Retail:** Supermarket shelves, prices, receipts, vending machines, distinct packaging.
- **Accommodation:** Interior details (switches, plugs, views from window).
- **Anomalies:** Anything broken, weird, funny, or culturally distinct.

**CRITICAL:** You must process images **one by one**. Read the image, write its description to the file, then move to the next photo. Do NOT accumulate descriptions—all pending writes will be lost if the process hangs.

### 3. Determine Description Length (The 3 Tiers)

**Tier 1: The Label (Short)**
*Use for:* Generic views, simple objects, repeating themes.
*Length:* 1-3 words.
*Examples:*

- "Embankment."
- "Manhole."
- "Evening streets."
- "Street signs."

**Tier 2: The Observation (Medium)**
*Use for:* Things with a specific detail worth noting.
*Length:* 1-2 sentences.
*Examples:*

- "Walk-through passage on the green metro line."
- "Stop line for cyclists. And a button to trigger the light."
- "Access to the central pool is denied without a cap."

**Tier 3: The Story / Fun Fact (Long)**
*Use for:* Unique objects, funny signs, complex interactions (buying tickets), interactions with people, or cultural shocks.
*Length:* A paragraph or more.
*Examples:*

- A story about a funny bus driver who counted passengers.
- A detailed explanation of how a confusing ticket machine works or how you got a discount.
- A breakdown of a grocery receipt or a specific local product.
- *Instruction:* If the image triggers a specific fact (e.g., "This building looks like X but is actually Y") or a little story, write it down!

### 4. Output format

```blade
@ru
  <p>Tier 3: История о том, как я пытался купить билет в этом автомате. Экран тугой, карты не принимает. Пришлось звать помощь.</p>
@endru
IMG_1234.jpeg

@ru
  <p>Tier 1: Турникеты.</p>
@en
  <p>Turnstiles.</p>
@endru
IMG_1235.jpeg

@ru
  <p>Tier 2: Разметка на полу подсказывает, где стоять в очереди.</p>
@en
  <p>Floor markings suggest where to stand in line.</p>
@endru
IMG_1236.jpeg
```

**CRITICAL:** You MUST prepend each unit (text + photo) with a blank line as in the output format example. Without the blank line, the drafting flow breaks.

### 5. Rules

- **Minimum Length:** Even "simple" descriptions should be at least a word or two. **Never leave it empty.** Tier 2 descriptions are the most welcome.
- **Language:** Both Russian (`@ru`) and English (`@en`) are mandatory.
- **Cleanup:** Delete lines for files that do not exist on disk.
- **Do not group images:** Keep one description per image.
- **Image filenames:** Keep `IMG_xxxx.yyy` lines as is.
- **No Sub-Agents:** Do not use sub-agents to describe photos. Sub-agents process images in isolation and lose the context of the whole story.
- **One unit at a time:** Write each photo's description to the file immediately after processing it. Do NOT batch multiple writes—the process will likely hang with nothing written.
- **Avoid boring filler words:** Never use words like `typical`, `classic`, `usual`, `ordinary`, `standard`, `familiar` (or Russian equivalents like «типичный», «классический», «обычный», «привычный», «типовой», «как обычно»). Name the concrete detail instead.

### 6. Translation & Localization

- **Smart Adaptation:** Do not translate blindly.
  - If the image contains English text and the Russian note explains it, do not translate that explanation back to English (it would be meaningless). Instead, provide context, a witty remark, or a different observation in English.
- **Currency:** English text shouldn't contain prices in RUB if the note is not about the country that uses RUB.

## Tools

To get metadata:

```bash
exiftool -json -DateTimeOriginal -OffsetTimeOriginal -GPSPosition -GPSAltitude -GPSImgDirection -LensModel -FocalLengthIn35mmFormat -LightValue -Orientation -ImageSize ~/Downloads/buffer/IMG_xxxx.jpeg
}
```

**CRITICAL:** You MUST pass all the specified parameters to `exiftool` because they are all needed to write a good description. Only change the file name.
