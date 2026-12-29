"""Generate synthetic knowledge archive fixtures. Run outside WordPress."""
import io, sys, zipfile, struct, stat, json
from pathlib import Path

out=Path(sys.argv[1] if len(sys.argv)>1 else Path(__file__).parent/'fixtures')
out.mkdir(parents=True,exist_ok=True)
def archive(entries):
    b=io.BytesIO()
    with zipfile.ZipFile(b,'w',compression=zipfile.ZIP_DEFLATED) as z:
        for name,contents in entries: z.writestr(name,contents)
    return b.getvalue()
def save(name,entries): (out/name).write_bytes(archive(entries))
def pdf():
    stream=b'BT /F1 12 Tf 50 700 Td (Approved synthetic packaging service) Tj ET'
    objs=[b'<< /Type /Catalog /Pages 2 0 R >>',b'<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
          b'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
          b'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
          b'<< /Length '+str(len(stream)).encode()+b' >>\nstream\n'+stream+b'\nendstream']
    buf=b'%PDF-1.4\n'; offsets=[0]
    for i,obj in enumerate(objs,1):
        offsets.append(len(buf));buf+=str(i).encode()+b' 0 obj\n'+obj+b'\nendobj\n'
    xref=len(buf);buf+=b'xref\n0 6\n0000000000 65535 f \n'
    for offset in offsets[1:]:buf+=f'{offset:010d} 00000 n \n'.encode()
    return buf+b'trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n'+str(xref).encode()+b'\n%%EOF\n'
content=b'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>'
doc=[('[Content_Types].xml',content),('word/document.xml',b'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Synthetic service document</w:t></w:r></w:p></w:body></w:document>')]
xlsx=[('[Content_Types].xml',content),('xl/workbook.xml',b'<workbook/>'),('xl/worksheets/sheet1.xml',b'<worksheet><row><c r="A1" t="inlineStr"><is><t>Packaging</t></is></c></row></worksheet>')]
docbytes=archive(doc);xlsbytes=archive(xlsx);pdfbytes=pdf()
(out/'sample.docx').write_bytes(docbytes);(out/'sample.xlsx').write_bytes(xlsbytes);(out/'text.pdf').write_bytes(pdfbytes)
# Synthetic shared-string tests. A valid small ZIP must not amplify repeated
# cell references into hundreds of MB of extracted strings before size checks.
shared_base=[('[Content_Types].xml',content),('xl/workbook.xml',b'<workbook/>')]
save('shared-small.xlsx',shared_base+[
    ('xl/sharedStrings.xml','<sst><si><r><t>Shared </t></r><r><t>service</t></r></si></sst>'),
    ('xl/worksheets/sheet1.xml','<worksheet><row><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>0</v></c></row><row><c r="A2" t="inlineStr"><is><t>Second row</t></is></c></row></worksheet>')])
shared_amplification=shared_base+[('xl/sharedStrings.xml','<sst><si><t>'+'x'*32000+'</t></si></sst>')]
cells='<c t="s"><v>0</v></c>'*9000
rows='<row><c t="s"><v>0</v></c></row>'*9000
save('shared-amplification-row.xlsx',shared_amplification+[('xl/worksheets/sheet1.xml','<worksheet><row>'+cells+'</row></worksheet>')])
save('shared-amplification-document.xlsx',shared_amplification+[('xl/worksheets/sheet1.xml','<worksheet>'+rows+'</worksheet>')])
(out/'active.docx').write_bytes(archive(doc+[('word/vbaProject.bin',b'INERT TEST MARKER')]))
save('valid.zip',[('nested/business.txt','Sample business'),('pricing.csv','title,description,price_inr\nPackaging,Design,5000\n'),('notes.md','# Notes'),('data.json',json.dumps({'sample':True})),('text.pdf',pdfbytes),('sample.docx',docbytes),('sample.xlsx',xlsbytes)])
for name,path,contents in [('traversal','../ab.txt',b'x'),('absolute','/ab.txt',b'x'),('backslash','a\\b.txt',b'x'),('exec','script.php',b'inert'),('nested','inner.zip',archive([('note.txt',b'x')])),('badjson','bad.json',b'{'),('badpdf','bad.pdf',b'not pdf'),('badencoding','bad.txt',b'\xff'),('fakeoffice','bad.docx',b'not office'),('drivepath','C:/test.txt',b'x')]:
    save(name+'.zip',[(path,contents)])
save('bomb.zip',[('large.txt',b'x'*2000001)])
save('total.zip',[(f'f{i}.txt',b'x'*2000000) for i in range(7)])
save('count.zip',[(f'f{i}.txt',b'x') for i in range(81)])
save('duplicate.zip',[('a.txt',b'x'),('A.TXT',b'y')])
save('empty.zip',[('__MACOSX/ignored.txt',b'x')])
link=zipfile.ZipInfo('link.txt');link.create_system=3;link.external_attr=(stat.S_IFLNK|0o777)<<16
save('symlink.zip',[(link,b'not-a-real-link')])
bad=bytearray(archive([('test.txt',b'valid')]))
central=bad.index(b'PK\x01\x02')
bad[central+16]^=1
(out/'crc.zip').write_bytes(bad)
print(f'Generated {len(list(out.iterdir()))} fixtures in {out}')
pptx=archive([('[Content_Types].xml',content),('ppt/presentation.xml',b'<presentation/>'),('ppt/slides/slide1.xml',b'<slide><p><t>Synthetic presentation service</t></p></slide>')])
odt=archive([('mimetype','application/vnd.oasis.opendocument.text'),('content.xml',b'<doc><p>Synthetic open document</p></doc>')])
ods=archive([('mimetype','application/vnd.oasis.opendocument.spreadsheet'),('content.xml',b'<doc><table><table-row><table-cell><p>Synthetic open sheet</p></table-cell></table-row></table></doc>')])
save('expanded-formats.zip',[('nested/guide.pptx',pptx),('nested/guide.odt',odt),('nested/guide.ods',ods),('nested/table.tsv','Name\tCost\nPackaging\t100'),('nested/__MACOSX/._guide.pptx',b'ignored'),('nested/.DS_Store',b'ignored')])
