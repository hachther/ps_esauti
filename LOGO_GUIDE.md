# Module Logo Guide for eSauti PrestaShop Module

## Overview

PrestaShop displays module logos in the Module Manager interface. The logo should be placed in the module's root directory.

## Logo File Requirements

### File Location
```
ps_esauti/
└── logo.png          # Main module logo (required)
```

### Image Specifications

**For PrestaShop 1.7.x:**
- **Filename:** `logo.png` (exactly this name, lowercase)
- **Format:** PNG with transparency
- **Dimensions:** 
  - **Recommended:** 200 x 200 pixels (square)
  - **Minimum:** 32 x 32 pixels
  - **Maximum:** 500 x 500 pixels
- **File Size:** Keep under 100KB for fast loading
- **Background:** Transparent (recommended) or white
- **Quality:** High resolution for retina displays

**For PrestaShop 8.x:**
- Same requirements as 1.7.x
- Supports SVG (as `logo.svg`) but PNG is more compatible

## File Placement

The logo file must be placed at:
```
/Users/hachther/Code/ps_esauti/logo.png
```

## How to Add Your Logo

### Option 1: Create/Upload Your Logo File

1. **Create a logo image** with your design tool (Photoshop, Illustrator, Figma, etc.)
   - Size: 200 x 200 pixels
   - Format: PNG
   - Transparent background

2. **Save as `logo.png`** (exact name, lowercase)

3. **Copy to module directory:**
   ```bash
   cp /path/to/your/logo.png /Users/hachther/Code/ps_esauti/logo.png
   ```

### Option 2: Use a Placeholder (for testing)

If you don't have a logo yet, you can use a simple placeholder:

**Using ImageMagick (command line):**
```bash
cd /Users/hachther/Code/ps_esauti
convert -size 200x200 xc:transparent \
  -fill "#4A90E2" -draw "circle 100,100 100,20" \
  -fill white -pointsize 60 -gravity center \
  -annotate +0+0 "eS" \
  logo.png
```

**Using online tools:**
1. Go to: https://www.canva.com or https://www.figma.com
2. Create 200x200px image
3. Add your branding/text
4. Export as PNG
5. Save as `logo.png` in module directory

### Option 3: Download from Brand Resources

If eSauti has official branding:
1. Download official eSauti logo
2. Resize to 200x200 pixels
3. Convert to PNG if needed
4. Save as `logo.png`

## Design Recommendations

### Style Guidelines

✅ **DO:**
- Use clear, recognizable branding
- Keep it simple and scalable
- Use high contrast colors
- Center the main element
- Use transparent background
- Test at different sizes
- Match your brand colors

❌ **DON'T:**
- Use very detailed images
- Include small text (hard to read)
- Use low resolution
- Use raster backgrounds
- Make it too complex
- Use gradients excessively

### Example Design Ideas

1. **Icon + Text:**
   - eSauti icon/symbol
   - "eSauti" text below or beside

2. **Letter Mark:**
   - Stylized "eS" or "E"
   - Brand colors

3. **Symbol Only:**
   - Abstract marketing/automation symbol
   - Simple geometric shape

4. **Brand Colors:**
   - Use your primary brand color
   - Add white or contrasting text

## Updating .gitignore

Since you have `.gitignore`, you may want to ensure `logo.png` is NOT ignored:

**Check your `.gitignore` file:**
```bash
# Remove logo.png from ignore list if present
# Or make sure it's not excluded
```

The current `.gitignore` should NOT include `logo.png`, so it should be committed to git.

## After Adding the Logo

### 1. Verify File Exists
```bash
ls -lh /Users/hachther/Code/ps_esauti/logo.png
```

Should show your logo file.

### 2. Check File Permissions
```bash
chmod 644 /Users/hachther/Code/ps_esauti/logo.png
```

Ensures PrestaShop can read the file.

### 3. Clear PrestaShop Cache

After adding/updating the logo:

1. Go to: **Advanced Parameters → Performance**
2. Click: **Clear cache**
3. Refresh Module Manager page

Or via command line:
```bash
rm -rf /path/to/prestashop/var/cache/*
```

### 4. Reinstall Module (if needed)

If the logo doesn't appear:

1. **Uninstall** the module
2. **Reinstall** the module
3. Logo should now appear in Module Manager

## Where the Logo Appears

The logo will be displayed in:

1. **Module Manager** (main list view)
   - Grid view: Large logo
   - List view: Small logo

2. **Module Configuration Page** (optional)
   - Can be shown in header

3. **Marketplace Listing** (if published)
   - Module card in PrestaShop Addons

## Testing Your Logo

### Check in Module Manager

1. Go to: **Modules → Module Manager**
2. Search for: "eSauti"
3. Your logo should appear on the module card

### Different Views

Test the logo in:
- Grid view (large icons)
- List view (small icons)
- Search results
- Module detail page

## Example Logo Code (PHP - Optional)

If you want to display the logo in your module configuration page:

```php
// In ps_esauti.php getContent() method
public function getContent()
{
    $output = '';
    
    // Display module logo in config page (optional)
    $output .= '<div class="panel">
        <div class="panel-heading text-center">
            <img src="' . $this->_path . 'logo.png" 
                 alt="eSauti" 
                 style="max-width: 200px; height: auto;" />
        </div>
    </div>';
    
    // ... rest of your code
    
    return $output;
}
```

## Troubleshooting

### Logo Not Appearing

1. **Check filename:** Must be exactly `logo.png` (lowercase)
2. **Check location:** Must be in module root directory
3. **Check permissions:** File must be readable (644)
4. **Clear cache:** PrestaShop caches module metadata
5. **Reinstall module:** Sometimes required for logo to register
6. **Check file format:** Must be valid PNG file

### Logo Looks Bad

1. **Increase resolution:** Use at least 200x200
2. **Use vector source:** Convert from SVG for sharpness
3. **Optimize PNG:** Use tools like TinyPNG or ImageOptim
4. **Check transparency:** Ensure alpha channel is correct
5. **Test background:** Test on both light and dark backgrounds

### Logo Too Large

1. **Compress image:** Use online compression tools
2. **Reduce dimensions:** 200x200 is usually sufficient
3. **Remove metadata:** Strip EXIF data
4. **Use PNG-8:** Instead of PNG-24 if colors allow

## Quick Start Commands

```bash
# Navigate to module directory
cd /Users/hachther/Code/ps_esauti

# Check if logo exists
ls -lh logo.png

# If creating a simple placeholder with ImageMagick:
convert -size 200x200 xc:transparent \
  -fill "#4A90E2" -draw "circle 100,100 100,20" \
  -fill white -pointsize 60 -gravity center \
  -annotate +0+0 "eS" \
  logo.png

# Or copy your existing logo
cp /path/to/your/logo.png ./logo.png

# Set correct permissions
chmod 644 logo.png

# Verify file
file logo.png  # Should show: PNG image data
```

## PrestaShop Logo API

PrestaShop provides a helper to get the logo URL in code:

```php
// Get module logo URL
$logo_url = $this->_path . 'logo.png';

// Or using Media class
$logo_url = Media::getMediaPath(_PS_MODULE_DIR_ . $this->name . '/logo.png');
```

## File Structure After Adding Logo

```
ps_esauti/
├── logo.png                  ← YOUR LOGO FILE
├── ps_esauti.php
├── config.xml
├── composer.json
├── controllers/
├── src/
├── translations/
├── views/
└── ... (other files)
```

## Recommended Tools

### Design Tools:
- **Figma** (free, web-based)
- **Canva** (free, web-based)
- **Adobe Illustrator** (professional)
- **Inkscape** (free, open-source)

### Image Optimization:
- **TinyPNG** (https://tinypng.com) - Online compression
- **ImageOptim** (Mac) - Desktop optimization
- **PNGOUT** - Command-line optimizer

### Conversion Tools:
- **ImageMagick** - Command-line tool
- **GIMP** - Free image editor
- **Photopea** (https://photopea.com) - Online Photoshop alternative

## Brand Consistency

For best results, your module logo should:
- Match eSauti brand colors
- Use eSauti fonts/typography (if applicable)
- Follow eSauti design guidelines
- Be consistent with other eSauti products

## Current Status

Currently, the module does NOT have a logo file. You need to:

1. ✅ Create or obtain a 200x200 PNG logo
2. ✅ Name it exactly: `logo.png`
3. ✅ Place it at: `/Users/hachther/Code/ps_esauti/logo.png`
4. ✅ Set permissions: `chmod 644 logo.png`
5. ✅ Clear PrestaShop cache
6. ✅ Reinstall module (if already installed)

## Next Steps

1. **Create your logo** using design tools
2. **Export as PNG** (200x200, transparent background)
3. **Save as `logo.png`** in module root
4. **Test in PrestaShop** Module Manager
5. **Commit to git** for version control

---

**Note:** The module is fully functional without a logo, but adding one makes it look more professional in the Module Manager interface.

**File Location:** `/Users/hachther/Code/ps_esauti/logo.png`  
**Required:** Yes (for professional appearance)  
**Format:** PNG, 200x200 pixels, transparent background  
**Status:** Not yet created - awaiting your logo design

