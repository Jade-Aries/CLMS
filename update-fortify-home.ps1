 = Get-Content 'config\fortify.php'
 =  -replace  home => / ,  home => /dashboard 
Set-Content 'config\fortify.php' 
