# Sample Vape Products Import File

## File Created ✅

**Filename**: `vape_products_import_sample.xlsx`  
**Location**: `d:\Other Projects\MY_POS\vape_products_import_sample.xlsx`

## Contents

The Excel file contains **2 sheets**:

### Sheet 1: Products Import (3 Vape Products)

| Product | Brand | SKU | Details |
|---------|-------|-----|---------|
| **Vape Pen Starter Kit** | VapeX | VAPE-STARTER-[timestamp] | Complete starter kit with battery and charger |
| **Premium E-Liquid 60ml** | CloudMaster | VAPE-LIQUID-[timestamp] | Premium quality e-liquid, various flavors |
| **Replacement Coils Pack** | VapeX | VAPE-COILS-[timestamp] | Pack of 5 replacement coils |

### All Columns Included:

✅ **name** - Product name  
✅ **brand** - Brand name (VapeX, CloudMaster)  
✅ **sku** - Unique SKU with timestamp  
✅ **barcode** - Unique barcode numbers  
✅ **distributor_id** - Valid distributor ID from your database  
✅ **cost_price** - Cost prices ($8-$25)  
✅ **sale_price** - Sale prices ($15-$45)  
✅ **stock_quantity** - Stock levels (50-100 units)  
✅ **low_stock_threshold** - Reorder points (10-20 units)  
✅ **description** - Product descriptions  
✅ **is_active** - All set to TRUE  

### Sheet 2: Instructions

Contains:
- Complete import instructions
- List of all available distributors
- Column requirements and formats
- Tips for successful import

## How to Use

### Step 1: Open the File
```
Double-click: vape_products_import_sample.xlsx
```

The file will open in Excel. You'll see:
- **Products Import** sheet with 3 vape products
- **Instructions** sheet with detailed guide

### Step 2: Review the Data (Optional)
- All fields are pre-filled with valid data
- SKU and barcode values are unique (timestamped)
- Distributor ID is valid for your database
- Ready to import as-is!

### Step 3: Import the File

1. Open your browser and go to: `http://127.0.0.1:8000/products`
2. Scroll to the **Import Products** section at the top
3. Click **"Choose file"** button
4. Select `vape_products_import_sample.xlsx`
5. Click **"Import"** button
6. Wait for success message

### Step 4: Verify Success

After import, you should see:
- ✅ "Products imported successfully" message
- ✅ **Total Products** count increases by 3 (from 8 to 11)
- ✅ Three new products appear in the table:
  - Vape Pen Starter Kit
  - Premium E-Liquid 60ml
  - Replacement Coils Pack

## Customizing the File

If you want to modify the products before importing:

### Change Product Details
- Edit any cell in rows 2-4
- Keep the column headers (row 1) unchanged

### Add More Products
- Copy row 2, 3, or 4
- Paste below row 4
- Update the SKU to be unique (e.g., VAPE-NEW-001)
- Update barcode to be unique (or leave empty)
- Modify other fields as needed

### Important Rules
1. **Don't change column headers** (row 1)
2. **Keep SKU unique** - no duplicates allowed
3. **Keep barcode unique** - if you use one
4. **Use valid distributor_id** - check Instructions sheet
5. **Prices must be numbers** - no dollar signs
6. **Quantities must be integers** - whole numbers only

## Troubleshooting

### If Import Fails

**Error: "SKU must be unique"**
- Solution: Change the SKU value to something that doesn't exist

**Error: "Distributor ID does not exist"**
- Solution: Check the Instructions sheet for valid IDs
- Use one of the listed distributor IDs

**Error: "Barcode must be unique"**
- Solution: Change the barcode or leave it empty

**Products not appearing**
- Refresh the page (F5)
- Check the product count increased
- Scroll down to see the new products

## File Details

- **Format**: Excel 2007+ (.xlsx)
- **Size**: ~10 KB
- **Sheets**: 2 (Products Import + Instructions)
- **Rows**: 3 products + 1 header row
- **Columns**: 11 (all required and optional fields)
- **Ready to import**: Yes! No modifications needed

## Next Steps

1. ✅ File is created and ready
2. ⏳ Open the file to review
3. ⏳ Import via /products page
4. ⏳ Verify 3 new products appear

---

**The sample file is ready to use!** Just import it and you'll have 3 vape products added to your inventory.
