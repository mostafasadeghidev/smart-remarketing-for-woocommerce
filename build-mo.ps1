# Compiles the plugin's .po files into binary .mo files (gettext format).
# Dev tool only — excluded from the release build.
# Usage: pwsh ./build-mo.ps1

$ErrorActionPreference = 'Stop'

function ConvertFrom-PoEscapes([string]$s) {
    $sb = [System.Text.StringBuilder]::new()
    for ($i = 0; $i -lt $s.Length; $i++) {
        $c = $s[$i]
        if ($c -eq '\' -and $i + 1 -lt $s.Length) {
            $i++
            switch ($s[$i]) {
                'n' { [void]$sb.Append("`n") }
                't' { [void]$sb.Append("`t") }
                'r' { [void]$sb.Append("`r") }
                '"' { [void]$sb.Append('"') }
                '\' { [void]$sb.Append('\') }
                default { [void]$sb.Append($s[$i]) }
            }
        } else {
            [void]$sb.Append($c)
        }
    }
    return $sb.ToString()
}

function Read-PoFile([string]$path) {
    $entries = [ordered]@{}
    $msgid = $null
    $msgstr = $null
    $mode = ''

    foreach ($line in (Get-Content -Path $path -Encoding UTF8)) {
        $trimmed = $line.Trim()

        if ($trimmed -match '^msgid\s+"(.*)"$') {
            if ($mode -eq 'msgstr' -and $null -ne $msgid) {
                $entries[$msgid] = $msgstr
            }
            $msgid = ConvertFrom-PoEscapes $Matches[1]
            $msgstr = $null
            $mode = 'msgid'
        }
        elseif ($trimmed -match '^msgstr\s+"(.*)"$') {
            $msgstr = ConvertFrom-PoEscapes $Matches[1]
            $mode = 'msgstr'
        }
        elseif ($trimmed -match '^"(.*)"$') {
            $part = ConvertFrom-PoEscapes $Matches[1]
            if ($mode -eq 'msgid') { $msgid += $part } elseif ($mode -eq 'msgstr') { $msgstr += $part }
        }
    }

    if ($mode -eq 'msgstr' -and $null -ne $msgid) {
        $entries[$msgid] = $msgstr
    }

    return $entries
}

function Write-MoFile([System.Collections.IDictionary]$entries, [string]$path) {
    $enc = [System.Text.UTF8Encoding]::new($false)

    $keys = @($entries.Keys)
    [System.Array]::Sort($keys, [System.StringComparer]::Ordinal)

    $n = $keys.Count
    $origBytes  = @(); $transBytes = @()
    foreach ($k in $keys) {
        $origBytes  += , $enc.GetBytes($k)
        $transBytes += , $enc.GetBytes([string]$entries[$k])
    }

    $headerSize   = 28
    $origTable    = $headerSize
    $transTable   = $headerSize + 8 * $n
    $hashOffset   = $headerSize + 16 * $n
    $stringsStart = $hashOffset  # hash table size 0

    $ms = [System.IO.MemoryStream]::new()
    $bw = [System.IO.BinaryWriter]::new($ms)

    $bw.Write([uint32]2500072158)   # magic 0x950412de
    $bw.Write([uint32]0)            # revision
    $bw.Write([uint32]$n)           # number of strings
    $bw.Write([uint32]$origTable)   # offset of originals table
    $bw.Write([uint32]$transTable)  # offset of translations table
    $bw.Write([uint32]0)            # hash table size
    $bw.Write([uint32]$hashOffset)  # hash table offset

    # Originals table.
    $offset = $stringsStart
    foreach ($b in $origBytes) {
        $bw.Write([uint32]$b.Length)
        $bw.Write([uint32]$offset)
        $offset += $b.Length + 1
    }

    # Translations table.
    foreach ($b in $transBytes) {
        $bw.Write([uint32]$b.Length)
        $bw.Write([uint32]$offset)
        $offset += $b.Length + 1
    }

    # String data.
    foreach ($b in $origBytes)  { $bw.Write($b); $bw.Write([byte]0) }
    foreach ($b in $transBytes) { $bw.Write($b); $bw.Write([byte]0) }

    $bw.Flush()
    [System.IO.File]::WriteAllBytes($path, $ms.ToArray())
    $bw.Dispose(); $ms.Dispose()
}

$languagesDir = Join-Path $PSScriptRoot 'languages'

foreach ($po in (Get-ChildItem -Path $languagesDir -Filter '*.po')) {
    $entries = Read-PoFile $po.FullName
    $moPath  = [System.IO.Path]::ChangeExtension($po.FullName, '.mo')
    Write-MoFile $entries $moPath
    Write-Host ("{0}: {1} strings -> {2}" -f $po.Name, $entries.Count, [System.IO.Path]::GetFileName($moPath))
}
